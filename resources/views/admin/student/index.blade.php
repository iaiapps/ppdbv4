@extends('layouts.dashboard')

@section('title', 'Student Page')

@section('content')
    @include('layouts.partial.name')

    <div class="bg-white rounded p-3 min-vh-100 ">
        <p class="fs-5 text-center">Data yang sudah mengisi Formulir Pendaftaran</p>
        <hr>

        <div class="d-flex gap-2 mb-3">
            <a href="{{ route('student.index') }}"
                class="btn btn-sm {{ !request('branch') || request('branch') === 'all' ? 'btn-primary' : 'btn-outline-primary' }}">
                Semua
            </a>
            <a href="{{ route('student.index', ['branch' => 'sditharum_1']) }}"
                class="btn btn-sm {{ request('branch') === 'sditharum_1' ? 'btn-success' : 'btn-outline-success' }}">
                Harum 1
            </a>
            <a href="{{ route('student.index', ['branch' => 'sditharum_2']) }}"
                class="btn btn-sm {{ request('branch') === 'sditharum_2' ? 'btn-info' : 'btn-outline-info' }}">
                Harum 2
            </a>
        </div>

        <a href="{{ route('student.export') }}" class="btn btn-success btn-sm mb-3"> export data user</a>
        <a href="{{ route('student.card') }}" class="btn btn-success btn-sm mb-3"> print kartu peserta </a>
        <a href="{{ route('student.undur') }}" class="btn btn-secondary btn-sm mb-3"> peserta mengundurkan diri </a>

        <table id="table" class="table table-bordered rounded align-middle">
            <thead>
                <tr>
                    <th class="text-center" scope="col">#</th>
                    <th class="text-center" scope="col">Nama/Gender</th>
                    <th class="text-center" scope="col">Asal Sekolah</th>
                    <th class="text-center" scope="col">Status</th>
                    <th class="text-center" scope="col">Act1</th>
                    <th class="text-center" scope="col">Act2</th>
                    <th class="text-center" scope="col">Dgr</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($students as $student)
                    <tr class="student-row" data-user-id="{{ $student->user->id }}">
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $student->full_name }} <br>
                            <span class="btn btn-sm btn-outline-primary py-0">
                                {{ $student->gender }}
                            </span> <br>
                            <span class="badge bg-{{ $student->user->branch_badge_class }} mt-1">
                                {{ $student->user->branch_short }}
                            </span>
                            <a href="{{ route('student.show', $student->id) }}"
                                class="btn btn-primary btn-sm mt-1 py-0">detail</a>
                        </td>
                        <td>{{ $student->school_origin }} <br>
                            ({{ $student->school_address }})
                        </td>

                        <td class="status-cell">{{ $student->user->status_label }}</td>
                        <td>
                            <a onclick="return confirm('Apakah anda yakin untuk mengedit akun ini ?');"
                                href="{{ route('student.edit', $student->id) }}"
                                class="btn btn-warning btn-sm mb-1 w-100">edit
                            </a>

                            <div class="block mb-1">
                                <form action="{{ route('student.retire', ['id' => $student->user->id]) }}" method="POST"
                                    data-ajax-action
                                    data-title="Konfirmasi Undur Diri"
                                    data-confirm="Apakah anda yakin menandai peserta ini mengundurkan diri?">
                                    @csrf
                                    <button type="submit" class="btn btn-secondary btn-sm w-100">undur</button>
                                </form>
                            </div>
                        </td>
                        <td>
                            <div class="block mb-1">
                                <form action="{{ route('student.accepted', ['id' => $student->user->id]) }}"
                                    method="POST" data-ajax-action
                                    data-title="Konfirmasi Terima"
                                    data-confirm="Apakah anda yakin menerima pendaftar ini?">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm w-100">terima</button>
                                </form>
                            </div>
                            <div class="block mb-1">
                                <form action="{{ route('student.accepted_note', ['id' => $student->user->id]) }}"
                                    method="POST" data-ajax-action
                                    data-title="Konfirmasi Terima dengan Catatan"
                                    data-confirm="Apakah anda yakin menerima pendaftar ini dengan catatan?">
                                    @csrf
                                    <button type="submit" class="btn btn-warning btn-sm w-100">terima dg catatan</button>
                                </form>
                            </div>
                            <div class="block">
                                <form action="{{ route('student.rejected', ['id' => $student->user->id]) }}"
                                    method="POST" data-ajax-action
                                    data-title="Konfirmasi Tolak"
                                    data-confirm="Apakah anda yakin menolak pendaftar ini?">
                                    @csrf
                                    <button type="submit" class="btn btn-danger btn-sm w-100">tolak</button>
                                </form>
                            </div>
                        </td>
                        <td class="text-center">
                            <form class="d-inline-block" data-bs-toggle="tooltip" data-bs-placement="top"
                                data-bs-title="Delete"
                                action="{{ route('student.destroy', $student->id) }}" method="post"
                                data-ajax-action
                                data-title="Konfirmasi Hapus"
                                data-confirm="Apakah anda yakin menghapus data ini?">
                                @csrf
                                @method('delete')
                                <button type="submit" class="btn btn-danger btn-sm">
                                    <i class="bi bi-trash3"></i> del
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach

            </tbody>
        </table>

    </div>

    <div class="modal fade" id="confirmActionModal" tabindex="-1" aria-labelledby="confirmActionModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmActionModalLabel">Konfirmasi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body" id="confirmActionBody">Apakah anda yakin?</div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary btn-sm" id="confirmActionBtn">Ya, lanjutkan</button>
                </div>
            </div>
        </div>
    </div>
@endsection
@include('layouts.partial.scripts')

@push('scripts')
    <script>
        $(document).ready(function() {
            $('#table').DataTable({
                "pageLength": 50,
                "responsive": true
            });
        });

        document.addEventListener('DOMContentLoaded', function() {
            const modalEl = document.getElementById('confirmActionModal');
            if (!modalEl) return;

            const actionModal = new bootstrap.Modal(modalEl);
            const titleEl = document.getElementById('confirmActionModalLabel');
            const bodyEl = document.getElementById('confirmActionBody');
            const confirmBtn = document.getElementById('confirmActionBtn');
            let pendingForm = null;

            function showToast(message, isError) {
                const wrap = document.createElement('div');
                wrap.className = 'position-fixed top-0 end-0 p-3';
                wrap.style.zIndex = '1080';

                const alert = document.createElement('div');
                alert.className = 'alert ' + (isError ? 'alert-danger' : 'alert-success') +
                    ' alert-dismissible fade show shadow-sm mb-2';
                alert.setAttribute('role', 'alert');
                alert.appendChild(document.createTextNode(message));

                const closeBtn = document.createElement('button');
                closeBtn.type = 'button';
                closeBtn.className = 'btn-close';
                closeBtn.setAttribute('data-bs-dismiss', 'alert');
                closeBtn.setAttribute('aria-label', 'Tutup');
                alert.appendChild(closeBtn);

                wrap.appendChild(alert);
                document.body.appendChild(wrap);
                setTimeout(() => wrap.remove(), 3500);
            }

            document.querySelectorAll('form[data-ajax-action]').forEach(function(form) {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    pendingForm = form;
                    titleEl.textContent = form.dataset.title || 'Konfirmasi';
                    bodyEl.textContent = form.dataset.confirm || 'Apakah anda yakin?';
                    actionModal.show();
                });
            });

            confirmBtn.addEventListener('click', async function() {
                if (!pendingForm) return;

                const form = pendingForm;
                const original = confirmBtn.innerHTML;
                confirmBtn.disabled = true;
                confirmBtn.innerHTML =
                    '<span class="spinner-border spinner-border-sm me-1"></span>Memproses...';

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: new FormData(form)
                    });

                    const data = await response.json().catch(() => ({}));

                    if (!response.ok || !data.success) {
                        const msg = response.status === 419 ?
                            'Sesi berakhir. Silakan refresh halaman.' :
                            (data.message || 'Gagal memproses. Silakan coba lagi.');
                        throw new Error(msg);
                    }

                    actionModal.hide();
                    const tr = form.closest('tr');

                    if (data.deleted && tr) {
                        let dt = null;
                        if (window.jQuery && jQuery.fn.DataTable) {
                            dt = jQuery('#table').DataTable();
                        }
                        if (dt) {
                            dt.row(tr).remove().draw(false);
                        } else {
                            tr.remove();
                        }
                        showToast('Data berhasil dihapus.');
                    } else if (tr) {
                        const statusCell = tr.querySelector('.status-cell');
                        if (statusCell && data.label) {
                            statusCell.textContent = data.label;
                        }
                        // Nonaktifkan tombol aksi yang baru saja dipakai
                        form.querySelectorAll('button').forEach(function(btn) {
                            btn.disabled = true;
                        });
                        showToast('Status diperbarui: ' + (data.label || ''));
                    }
                } catch (err) {
                    showToast(err.message || 'Terjadi kesalahan.', true);
                } finally {
                    confirmBtn.disabled = false;
                    confirmBtn.innerHTML = original;
                    pendingForm = null;
                }
            });
        });
    </script>
@endpush
