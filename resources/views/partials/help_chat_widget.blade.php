@php
    $helpPortalRole = $helpWidgetData['portalRole'] ?? 'mahasiswa';
    $helpRoutePrefix = $helpWidgetData['routePrefix'] ?? 'mahasiswa.help';
    $helpLaporans = $helpWidgetData['laporans'] ?? collect();
    $helpTargets = $helpWidgetData['targets'] ?? collect();
    $isMahasiswaHelp = $helpPortalRole === 'mahasiswa';
@endphp

<div class="modal fade" id="modal_help_center" tabindex="-1" aria-labelledby="modalHelpCenterLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg overflow-hidden">
            <div class="modal-header border-0 text-white py-5 px-6" style="background: linear-gradient(135deg, #0E2046 0%, #0A1837 55%, #007CA8 100%);">
                <div>
                    <h4 class="modal-title text-white fw-bolder fs-4 mb-0" id="modalHelpCenterLabel">
                        {{ $isMahasiswaHelp ? 'Lapor Kendala Dosen Pembimbing' : 'Lapor Mahasiswa Bermasalah Bimbingan' }}
                    </h4>
                </div>
                <button type="button" class="btn btn-sm btn-icon btn-active-light-primary text-white" data-bs-dismiss="modal" aria-label="Tutup">
                    <i class="fas fa-times fs-4 text-white"></i>
                </button>
            </div>

            <div class="modal-body p-6">
                <ul class="nav nav-pills nav-pills-custom mb-5 gap-2" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-bolder fs-7 px-4 py-2" id="tab-help-new-btn" data-bs-toggle="pill" data-bs-target="#tab_help_new" type="button" role="tab">
                            Kirim Laporan Baru
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bolder fs-7 px-4 py-2" id="tab-help-chat-btn" data-bs-toggle="pill" data-bs-target="#tab_help_history" type="button" role="tab">
                            Riwayat &amp; Chat (<span id="help_widget_ticket_count">{{ $helpLaporans->count() }}</span>)
                        </button>
                    </li>
                    <li class="nav-item ms-auto">
                        <a href="{{ route($helpRoutePrefix.'.index') }}" class="btn btn-sm btn-light-primary fw-bolder">
                            Buka Tampilan Penuh
                        </a>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- Tab 1: Kirim Laporan Baru -->
                    <div class="tab-pane fade show active" id="tab_help_new" role="tabpanel">
                        <div id="help_widget_feedback" class="d-none mb-4"></div>

                        <form id="form_help_widget_new" method="POST" action="{{ route($helpRoutePrefix.'.store') }}">
                            @csrf

                            <div class="mb-4">
                                <label class="form-label fw-bolder text-dark fs-7 mb-2">
                                    {{ $isMahasiswaHelp ? 'Pilih Dosen Pembimbing Terkait' : 'Pilih Mahasiswa Terkait' }}
                                </label>
                                <select name="terlapor_id" id="help_widget_terlapor_id" class="form-select form-select-solid fs-7" data-control="select2" data-dropdown-parent="#modal_help_center" data-placeholder="{{ $isMahasiswaHelp ? '-- Pilih Dosen Pembimbing (Opsional) --' : '-- Pilih Mahasiswa Bimbingan (Opsional) --' }}" data-allow-clear="true">
                                    <option value="">{{ $isMahasiswaHelp ? '-- Pilih Dosen Pembimbing (Opsional) --' : '-- Pilih Mahasiswa Bimbingan (Opsional) --' }}</option>
                                    @foreach ($helpTargets as $target)
                                        <option value="{{ $target->id }}">
                                            {{ $target->name }}{{ $target->nomor_induk ? ' ('.$target->nomor_induk.')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-5">
                                <label for="help_widget_pesan" class="form-label fw-bolder text-dark required fs-7 mb-2">
                                    Detail laporan
                                </label>
                                <textarea name="pesan" id="help_widget_pesan" rows="4" class="form-control form-control-solid fs-7" placeholder="{{ $isMahasiswaHelp ? 'Tuliskan detail laporan kendala komunikasi dengan dosen pembimbing...' : 'Tuliskan detail laporan kendala bimbingan mahasiswa terkait...' }}" required></textarea>
                            </div>

                            <div class="d-flex justify-content-end gap-2">
                                <button type="button" class="btn btn-sm btn-light fw-bold" data-bs-dismiss="modal">Tutup</button>
                                <button type="submit" id="btn_submit_help_widget" class="btn btn-sm btn-primary fw-bolder px-5">
                                    Kirim
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Tab 2: Riwayat Laporan & Chat Thread -->
                    <div class="tab-pane fade" id="tab_help_history" role="tabpanel">
                        <div id="help_widget_threads_container">
                            @forelse ($helpLaporans as $lap)
                                <div class="border border-gray-200 rounded p-4 mb-4 bg-light-subtle">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                        <div>
                                            <div class="fw-bolder text-dark fs-7">{{ $lap->judul }}</div>
                                            <div class="text-muted fs-8">
                                                Terkait: {{ $lap->terlapor?->name ?? 'Umum' }} &bull;
                                                {{ $lap->created_at?->translatedFormat('d M Y H:i') }}
                                            </div>
                                        </div>
                                        <span class="badge badge-light-{{ $lap->status_badge }} fw-bolder fs-8">
                                            {{ $lap->status }}
                                        </span>
                                    </div>

                                    <div class="bg-white border border-gray-200 rounded p-3 mb-3 scroll-y mh-200px">
                                        @foreach ($lap->pesans as $msg)
                                            @php $isSelfMsg = (int) $msg->user_id === (int) auth()->id(); @endphp
                                            <div class="d-flex flex-column mb-3 {{ $isSelfMsg ? 'align-items-end' : 'align-items-start' }}">
                                                <div class="fs-9 text-muted mb-1">
                                                    <strong>{{ $msg->user?->name ?? 'Pengguna' }}</strong> ({{ $msg->peran_label }}) &bull; {{ $msg->created_at?->format('d/m H:i') }}
                                                </div>
                                                <div class="px-3 py-2 rounded fs-7 mw-75 {{ $isSelfMsg ? 'bg-primary text-white' : 'bg-light-primary text-dark border border-primary' }}">
                                                    {{ $msg->pesan }}
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    <form method="POST" action="{{ route($helpRoutePrefix.'.pesan', $lap) }}" class="d-flex gap-2 form-help-reply">
                                        @csrf
                                        <input type="text" name="pesan" class="form-control form-control-sm form-control-solid" placeholder="Tulis balasan chat lanjutan..." required />
                                        <button type="submit" class="btn btn-sm btn-primary fw-bolder px-4">Kirim</button>
                                    </form>
                                </div>
                            @empty
                                <div class="text-center py-8 text-muted fs-7" id="help_widget_empty_state">
                                    Anda belum memiliki riwayat laporan kendala. Silakan kirim laporan baru pada tab di sebelah kiri.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const newForm = document.getElementById('form_help_widget_new');
    const feedbackBox = document.getElementById('help_widget_feedback');
    const helpModalEl = document.getElementById('modal_help_center');
    const targetSelect = document.getElementById('help_widget_terlapor_id');
    let targetsLoaded = false;

    if (helpModalEl && targetSelect) {
        helpModalEl.addEventListener('show.bs.modal', async function () {
            if (targetsLoaded) {
                return;
            }
            targetsLoaded = true;
            try {
                const res = await fetch("{{ route($helpRoutePrefix.'.targets') }}", {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) {
                    return;
                }
                const payload = await res.json();
                const existingIds = new Set(Array.from(targetSelect.options).map(o => String(o.value)));
                (payload.targets || []).forEach(function (t) {
                    if (existingIds.has(String(t.id))) {
                        return;
                    }
                    const opt = document.createElement('option');
                    opt.value = String(t.id);
                    opt.textContent = t.name + (t.nomor_induk ? ' (' + t.nomor_induk + ')' : '');
                    targetSelect.appendChild(opt);
                });
                if (window.jQuery && window.jQuery(targetSelect).data('select2')) {
                    window.jQuery(targetSelect).trigger('change.select2');
                }
            } catch (e) {
                // Keep assigned targets when network call fails
            }
        });
    }

    if (newForm) {
        newForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            const submitBtn = document.getElementById('btn_submit_help_widget');
            if (submitBtn) {
                submitBtn.disabled = true;
            }

            try {
                const formData = new FormData(newForm);
                const response = await fetch(newForm.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: formData
                });

                const data = await response.json();
                if (!response.ok) {
                    const errMsg = data?.message || 'Gagal mengirim laporan.';
                    if (feedbackBox) {
                        feedbackBox.className = 'alert alert-danger p-3 mb-4 fs-7';
                        feedbackBox.textContent = errMsg;
                    }
                    return;
                }

                if (feedbackBox) {
                    feedbackBox.className = 'alert alert-light-success border border-success p-3 mb-4 fs-7 fw-semibold';
                    feedbackBox.textContent = data.message || 'Laporan berhasil dikirim ke Admin dan Kepala Prodi.';
                }

                newForm.reset();
                if (window.SimbimUI) {
                    window.SimbimUI.syncSelect2Value('#help_widget_terlapor_id', '');
                }

                const countEl = document.getElementById('help_widget_ticket_count');
                if (countEl) {
                    countEl.textContent = String((parseInt(countEl.textContent || '0', 10) || 0) + 1);
                }

                const container = document.getElementById('help_widget_threads_container');
                const emptyState = document.getElementById('help_widget_empty_state');
                if (emptyState) {
                    emptyState.remove();
                }

                if (container && data.laporan) {
                    const lap = data.laporan;
                    const firstMsg = (lap.pesans && lap.pesans[0]) ? lap.pesans[0].pesan : '';
                    const wrapper = document.createElement('div');
                    wrapper.className = 'border border-primary rounded p-4 mb-4 bg-light-primary';
                    const titleEl = document.createElement('div');
                    titleEl.className = 'fw-bolder text-dark fs-7 mb-1';
                    titleEl.textContent = lap.judul || 'Laporan Baru';
                    const metaEl = document.createElement('div');
                    metaEl.className = 'text-muted fs-8 mb-2';
                    metaEl.textContent = 'Terkait: ' + (lap.terlapor ? lap.terlapor.name : 'Umum') + ' • Status: ' + (lap.status || 'Menunggu');
                    const bodyEl = document.createElement('div');
                    bodyEl.className = 'bg-white border border-gray-200 rounded p-3 fs-7 text-dark';
                    bodyEl.textContent = firstMsg;

                    wrapper.appendChild(titleEl);
                    wrapper.appendChild(metaEl);
                    wrapper.appendChild(bodyEl);
                    container.prepend(wrapper);
                }
            } catch (err) {
                if (feedbackBox) {
                    feedbackBox.className = 'alert alert-danger p-3 mb-4 fs-7';
                    feedbackBox.textContent = 'Terjadi kesalahan koneksi saat mengirim laporan.';
                }
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                }
            }
        });
    }
});
</script>
@endpush
