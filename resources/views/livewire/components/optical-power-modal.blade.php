<div>
    @if ($open)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4 backdrop-blur-[1px]"
            role="dialog"
            aria-modal="true"
            aria-labelledby="optical-modal-title"
        >
            <form
                wire:submit="save"
                class="w-full max-w-lg space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl"
            >
                <div class="flex items-start justify-between gap-3 border-b border-slate-200 pb-3">
                    <div>
                        <h2 id="optical-modal-title" class="text-base font-bold text-slate-900">
                            Catat / Perbarui Redaman Optik
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            @if ($lockedOdp)
                                ODP: <span class="font-semibold text-slate-700">{{ $lockedOdp->name }}</span>
                            @elseif ($pon)
                                PON {{ $pon->pon_number }}{{ $pon->label ? ' — '.$pon->label : '' }}
                            @endif
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeModal"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                        aria-label="Tutup modal"
                    >
                        &times;
                    </button>
                </div>

                @if ($errorMessage)
                    <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800">
                        {{ $errorMessage }}
                    </div>
                @endif

                <div class="space-y-3">
                    @if ($odpId === null && $odpOptions->isNotEmpty())
                        <div>
                            <label for="opt-modal-odp" class="block text-xs font-semibold text-slate-700">ODP (opsional)</label>
                            <select
                                id="opt-modal-odp"
                                wire:model.live="selectedOdpId"
                                class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"
                            >
                                <option value="">Level PON saja</option>
                                @foreach ($odpOptions as $odpOption)
                                    <option value="{{ $odpOption->id }}">{{ $odpOption->name }} ({{ $odpOption->code }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label for="opt-modal-customer" class="block text-xs font-semibold text-slate-700">Pelanggan (opsional)</label>
                        <select
                            id="opt-modal-customer"
                            wire:model.live="selectedCustomerId"
                            class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"
                        >
                            <option value="">{{ $lockedOdp ? 'Level ODP saja' : 'Tanpa pelanggan (Level PON/ODP)' }}</option>
                            @foreach ($customerOptions as $customerOption)
                                <option value="{{ $customerOption->id }}">
                                    {{ $customerOption->name }}
                                    @if ($customerOption->odpPort) (Port {{ $customerOption->odpPort->port_number }}) @endif
                                    @if ($customerOption->rx_power_dbm !== null) — {{ $customerOption->rx_power_dbm }} dBm @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if ($pon || $selectedOdp)
                        <div class="space-y-1 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs text-slate-600">
                            @if ($pon)
                                <p>
                                    Acuan SFP PON:
                                    <span class="font-semibold text-slate-800">{{ $pon->sfp_type ?: '—' }}</span>
                                    <span class="font-mono text-slate-700">({{ $pon->sfp_tx_power_dbm !== null ? $pon->sfp_tx_power_dbm.' dBm' : 'TX belum diisi' }})</span>
                                    <span class="text-slate-500">— diubah melalui edit data PON.</span>
                                </p>
                            @endif
                            @if ($selectedOdp)
                                <p>
                                    Acuan IN ODP:
                                    <span class="font-mono font-semibold text-slate-800">{{ $selectedOdp->in_power_dbm !== null ? $selectedOdp->in_power_dbm.' dBm' : 'belum diisi' }}</span>
                                    <span class="text-slate-500">— diubah melalui edit data ODP.</span>
                                </p>
                            @endif
                        </div>
                    @endif

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="opt-modal-odp-out" class="block text-xs font-medium text-slate-700">OUT ODP (dBm)</label>
                            <input
                                id="opt-modal-odp-out"
                                type="text"
                                inputmode="decimal"
                                wire:model="odpOutDbm"
                                placeholder="Contoh: -18.50"
                                class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-sm"
                            >
                            @error('odpOutDbm') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="opt-modal-rx" class="block text-xs font-medium text-slate-700">RX Pelanggan (dBm)</label>
                            <input
                                id="opt-modal-rx"
                                type="text"
                                inputmode="decimal"
                                wire:model="customerRxDbm"
                                placeholder="Contoh: -21.30"
                                class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-sm"
                            >
                            @error('customerRxDbm') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="opt-modal-notes" class="block text-xs font-medium text-slate-700">Catatan pengukuran (opsional)</label>
                        <textarea
                            id="opt-modal-notes"
                            rows="2"
                            wire:model="notes"
                            placeholder="Contoh: Pengukuran ulang pasca ganti patchcord..."
                            class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"
                        ></textarea>
                        @error('notes') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex flex-col-reverse justify-end gap-2.5 border-t border-slate-200 pt-3 sm:flex-row">
                    <button
                        type="button"
                        wire:click="closeModal"
                        class="inline-flex min-h-10 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="noc-box-blue inline-flex min-h-10 items-center justify-center rounded-xl px-4 py-2 text-sm font-bold transition hover:brightness-110 disabled:opacity-60"
                    >
                        <span wire:loading.remove wire:target="save">Simpan Redaman</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
