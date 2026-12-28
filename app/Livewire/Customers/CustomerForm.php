<?php

namespace App\Livewire\Customers;

use App\Enums\CustomerStatus;
use App\Models\Area;
use App\Models\AreaVillage;
use App\Models\Customer;
use App\Services\AppSettingsService;
use App\Services\CustomerConnectionService;
use App\Support\CoordinateParser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class CustomerForm extends Component
{
    use WithFileUploads;
    #[Locked]
    public ?int $customerId = null;

    public string $areaId = '';

    public string $areaVillageId = '';

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $address = '';

    public string $coordinates = '';

    public string $servicePackage = '';

    public string $status = 'pending';

    public string $installedAt = '';

    public string $onuSerialNumber = '';

    public string $onuType = '';

    public string $rxPowerDbm = '';

    public string $macAddress = '';

    public string $notes = '';

    public $ktpPhoto = null;

    public $housePhoto = null;

    public $registrationPhoto = null;

    /**
     * @var array<string, bool>
     */
    public array $removePhotos = [];

    public function mount(?Customer $customer = null): void
    {
        if ($customer && $customer->exists) {
            Gate::authorize('update', $customer);
            $this->customerId = $customer->id;
            $this->areaId = (string) $customer->area_id;
            $this->areaVillageId = (string) ($customer->area_village_id ?? '');
            $this->name = $customer->name;
            $this->phone = (string) ($customer->phone ?? '');
            $this->email = (string) ($customer->email ?? '');
            $this->address = (string) ($customer->address ?? '');
            $this->coordinates = CoordinateParser::format($customer->latitude, $customer->longitude);
            $this->servicePackage = (string) ($customer->service_package ?? '');
            $this->status = $customer->status->value;
            $this->installedAt = $customer->installed_at?->format('Y-m-d') ?? '';
            $this->onuSerialNumber = (string) ($customer->onu_serial_number ?? '');
            $this->onuType = (string) ($customer->onu_type ?? '');
            $this->rxPowerDbm = $customer->rx_power_dbm !== null ? (string) $customer->rx_power_dbm : '';
            $this->macAddress = (string) ($customer->mac_address ?? '');
            $this->notes = (string) ($customer->notes ?? '');

            return;
        }

        Gate::authorize('create', Customer::class);

        $this->status = app(AppSettingsService::class)->defaultCustomerStatus();
    }

    public function updatedAreaId(): void
    {
        $this->areaVillageId = '';
    }

    public function updated(string $property): void
    {
        foreach (Customer::PHOTO_FIELDS as $type => $meta) {
            if ($property === $meta['property'] && $this->{$property} !== null) {
                unset($this->removePhotos[$type]);
            }
        }
    }

    public function clearPhoto(string $type): void
    {
        $meta = Customer::PHOTO_FIELDS[$type] ?? null;
        if ($meta === null) {
            return;
        }

        $property = $meta['property'];
        if ($this->{$property} !== null) {
            $this->{$property} = null;
            $this->resetValidation('ktp_photo');
            $this->resetValidation('house_photo');
            $this->resetValidation('registration_photo');

            return;
        }

        $this->removePhotos[$type] = true;
    }

    public function undoRemovePhoto(string $type): void
    {
        unset($this->removePhotos[$type]);
    }

    public function save(CustomerConnectionService $service)
    {
        $existing = $this->customerId !== null ? Customer::query()->findOrFail($this->customerId) : null;
        if ($existing) {
            Gate::authorize('update', $existing);
        } else {
            Gate::authorize('create', Customer::class);
        }

        $this->name = trim($this->name);
        $phone = trim($this->phone);
        $email = mb_strtolower(trim($this->email));
        $address = trim($this->address);
        $servicePackage = trim($this->servicePackage);
        $installedAt = trim($this->installedAt);
        $onuSerial = trim($this->onuSerialNumber);
        $onuType = trim($this->onuType);
        $rxPower = str_replace(',', '.', trim($this->rxPowerDbm));
        $macAddress = mb_strtoupper(trim($this->macAddress));
        $notes = trim($this->notes);

        $coordinateErrors = [];
        try {
            $parsedCoordinates = CoordinateParser::parse($this->coordinates);
        } catch (ValidationException $exception) {
            $coordinateErrors = $exception->errors();
            $parsedCoordinates = ['latitude' => null, 'longitude' => null];
        }

        $validator = Validator::make([
            'area_id' => $this->areaId !== '' ? (int) $this->areaId : null,
            'area_village_id' => $this->areaVillageId !== '' ? (int) $this->areaVillageId : null,
            'name' => $this->name,
            'phone' => $phone !== '' ? $phone : null,
            'email' => $email !== '' ? $email : null,
            'address' => $address !== '' ? $address : null,
            'latitude' => $parsedCoordinates['latitude'],
            'longitude' => $parsedCoordinates['longitude'],
            'service_package' => $servicePackage !== '' ? $servicePackage : null,
            'status' => $this->status,
            'installed_at' => $installedAt !== '' ? $installedAt : null,
            'onu_serial_number' => $onuSerial !== '' ? $onuSerial : null,
            'onu_type' => $onuType !== '' ? $onuType : null,
            'rx_power_dbm' => $rxPower !== '' ? $rxPower : null,
            'mac_address' => $macAddress !== '' ? $macAddress : null,
            'notes' => $notes !== '' ? $notes : null,
            'ktp_photo' => $this->ktpPhoto,
            'house_photo' => $this->housePhoto,
            'registration_photo' => $this->registrationPhoto,
        ], [
            'area_id' => ['required', 'integer', Rule::exists('areas', 'id')],
            'area_village_id' => [
                'nullable',
                'integer',
                Rule::exists('area_villages', 'id')->where(fn ($query) => $query->where('area_id', (int) $this->areaId)),
            ],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:2000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'service_package' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(array_map(fn (CustomerStatus $s) => $s->value, CustomerStatus::cases()))],
            'installed_at' => ['nullable', 'date'],
            'onu_serial_number' => ['nullable', 'string', 'max:100'],
            'onu_type' => ['nullable', 'string', 'max:100'],
            'rx_power_dbm' => ['nullable', 'numeric', 'between:-60,10'],
            'mac_address' => ['nullable', 'string', 'max:17'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'ktp_photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'house_photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'registration_photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'area_id.required' => 'Wilayah wajib dipilih.',
            'area_id.exists' => 'Wilayah yang dipilih tidak valid.',
            'area_village_id.exists' => 'Desa yang dipilih tidak termasuk dalam wilayah tersebut.',
            'name.required' => 'Nama lengkap pelanggan wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'address.required' => 'Alamat pemasangan wajib diisi.',
            'installed_at.date' => 'Format tanggal pemasangan tidak valid.',
            'ktp_photo.image' => 'Foto KTP harus berupa gambar yang valid.',
            'ktp_photo.mimes' => 'Foto KTP harus berformat JPG, JPEG, PNG, atau WEBP.',
            'ktp_photo.max' => 'Ukuran Foto KTP maksimal 5 MB.',
            'house_photo.image' => 'Foto Rumah harus berupa gambar yang valid.',
            'house_photo.mimes' => 'Foto Rumah harus berformat JPG, JPEG, PNG, atau WEBP.',
            'house_photo.max' => 'Ukuran Foto Rumah maksimal 5 MB.',
            'registration_photo.image' => 'Foto Regis harus berupa gambar yang valid.',
            'registration_photo.mimes' => 'Foto Regis harus berformat JPG, JPEG, PNG, atau WEBP.',
            'registration_photo.max' => 'Ukuran Foto Regis maksimal 5 MB.',
        ]);

        if ($coordinateErrors !== []) {
            $validator->after(function ($v) use ($coordinateErrors): void {
                foreach ($coordinateErrors as $field => $messages) {
                    foreach ($messages as $message) {
                        $v->errors()->add($field, $message);
                    }
                }
            });
        }

        $validated = $validator->validate();
        $photoFiles = [
            'ktp' => $validated['ktp_photo'] ?? null,
            'house' => $validated['house_photo'] ?? null,
            'registration' => $validated['registration_photo'] ?? null,
        ];
        unset($validated['ktp_photo'], $validated['house_photo'], $validated['registration_photo']);

        $removeTypes = array_keys(array_filter($this->removePhotos));
        $actor = Auth::user();

        $saved = $service->saveCustomer($existing, $validated, $actor);
        $service->syncPhotos($saved, $photoFiles, $removeTypes, $actor);

        session()->flash('status', $existing
            ? 'Data pelanggan berhasil diperbarui.'
            : 'Pelanggan baru berhasil ditambahkan.');

        return redirect()->route('customers.show', $saved);
    }

    public function render()
    {
        $editingCustomer = $this->customerId !== null ? Customer::query()->findOrFail($this->customerId) : null;
        if ($editingCustomer) {
            Gate::authorize('update', $editingCustomer);
        } else {
            Gate::authorize('create', Customer::class);
        }

        $pageTitle = $editingCustomer === null ? 'Tambah pelanggan' : 'Edit pelanggan';

        $villages = $this->areaId !== ''
            ? AreaVillage::query()->where('area_id', (int) $this->areaId)->orderBy('name')->get(['id', 'name', 'district'])
            : collect();

        $existingPhotos = [];
        foreach (Customer::photoTypes() as $type) {
            $existingPhotos[$type] = $editingCustomer?->photoUrl($type);
        }

        return view('livewire.customers.form', [
            'editing' => $editingCustomer !== null,
            'areas' => Area::query()->orderBy('name')->get(['id', 'name', 'code', 'is_active']),
            'villages' => $villages,
            'statuses' => CustomerStatus::cases(),
            'photoFields' => Customer::PHOTO_FIELDS,
            'existingPhotos' => $existingPhotos,
        ])->layout('components.layouts.app', [
            'title' => $pageTitle,
            'pageTitle' => $pageTitle,
            'tabTitle' => $editingCustomer ? 'Edit: '.$editingCustomer->name : $pageTitle,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Pelanggan', 'url' => route('customers.index')],
                ['label' => $pageTitle],
            ],
        ]);
    }
}
