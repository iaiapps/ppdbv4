<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\User;
use App\Models\Student;
use App\Models\Document;
use App\Models\Timeline;
use App\Models\CostCategory;
use Illuminate\Http\Request;
use App\Exports\StudentExport;
use App\Exports\RegExport;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class StudentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Student::with(['user', 'cost_category', 'document', 'payment']);

        if ($request->has('branch') && $request->branch !== 'all') {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('branch', $request->branch);
            });
        }

        $students = $query->get();
        return view('admin.student.index', compact('students'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // cek apakah popup sudah pernah ditampilkan dalam sesi ini
        if (!session()->has('popup_shown')) {
            session(['popup_shown' => true]);
            $showPopup = true;
        } else {
            $showPopup = false;
        }

        $user = Auth::user();
        $jadwal = \App\Models\Setting::where('name', 'jadwal')->first();

        return view('student.form', compact('showPopup', 'user', 'jadwal'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        /** @var \App\Models\User */

        $user = Auth::user();
        $id = $user->id;

        try {
            // Validasi inputan form
            $validated = $request->validate([
                'full_name'   => 'required|string|max:255',
                'nick_name'   => 'required|string|max:100',
                'nik'         => 'required|string|max:20',
                'kk'          => 'required|string|max:20',
                'school_origin' => 'required|string|max:255',
                'school_address' => 'nullable|string|max:255',
                'school_nisn' => 'nullable|string|max:20',
                'gender'      => 'required|string',
                'place_birth' => 'required|string|max:100',
                'date_birth'  => 'required|date',
                'special_needs' => 'nullable|string',
                'is_hyperactive' => 'required|string|in:Ya,Tidak',
                'is_difficult_focus' => 'required|string|in:Ya,Tidak',
                'is_impulse_control' => 'required|string|in:Ya,Tidak',
                'is_extreme_tantrum' => 'required|string|in:Ya,Tidak',
                'needs_shadow_teacher' => 'required|string|in:Ya,Tidak',
                'saudara_kandung_di_sdit' => 'required|string|in:Ya,Tidak',
                'saudara_count' => 'nullable|integer|min:1|max:10',
                'saudara_names' => 'nullable|string|max:255',
                'living'      => 'required|string|max:100',
                'address'     => 'required|string',
                'rtrw'        => 'nullable|string|max:20',
                'postalcode'  => 'nullable|string|max:10',
                'desa'        => 'nullable|string|max:100',
                'kecamatan'   => 'nullable|string|max:100',
                'kota'        => 'nullable|string|max:100',
                'provinsi'    => 'nullable|string|max:100',
                'dad'         => 'nullable|string|max:255',
                'dad_edu'     => 'nullable|string|max:100',
                'dad_occupation' => 'nullable|string|max:100',
                'dad_income'  => 'nullable|string|max:100',
                'dad_phone'   => 'nullable|string|max:20',
                'mom'         => 'nullable|string|max:255',
                'mom_edu'     => 'nullable|string|max:100',
                'mom_occupation' => 'nullable|string|max:100',
                'mom_income'  => 'nullable|string|max:100',
                'mom_phone'   => 'nullable|string|max:20',
                'document'    => 'required|file|image|mimes:jpeg,jpg,png|max:3072',
            ], [
                'full_name.required' => 'Nama lengkap wajib diisi',
                'nick_name.required' => 'Nama panggilan wajib diisi',
                'nik.required' => 'NIK wajib diisi',
                'kk.required' => 'Nomor KK wajib diisi',
                'school_origin.required' => 'Asal sekolah wajib diisi',
                'gender.required' => 'Jenis kelamin wajib dipilih',
                'place_birth.required' => 'Tempat lahir wajib diisi',
                'date_birth.required' => 'Tanggal lahir wajib diisi',
                'is_hyperactive.required' => 'Pertanyaan hiperaktif wajib dipilih',
                'is_difficult_focus.required' => 'Pertanyaan sulit fokus wajib dipilih',
                'is_impulse_control.required' => 'Pertanyaan kontrol impuls wajib dipilih',
                'is_extreme_tantrum.required' => 'Pertanyaan tantrum ekstrim wajib dipilih',
                'needs_shadow_teacher.required' => 'Pertanyaan shadow teacher wajib dipilih',
                'saudara_kandung_di_sdit.required' => 'Pertanyaan saudara kandung wajib dipilih',
                'living.required' => 'Tempat tinggal wajib dipilih',
                'address.required' => 'Alamat wajib diisi',
                'document.required' => 'Foto wajib diunggah',
                'document.mimes' => 'Format foto harus JPG atau PNG',
                'document.max' => 'Ukuran foto maksimal 3 MB',
            ]);

            // ✅ Ambil data dari validasi
            $data = $validated;
            $data['user_id'] = $id;
            $data['branch'] = $user->branch; // Copy branch dari User
            unset($data['document']);

            Student::updateOrCreate(
                ['user_id' => $id], // kondisi unik
                $data // data yang diupdate/isi
            );

            // Upload dokumen foto
            $file = $request->file('document');
            $file_name = $id . '-user-' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(storage_path('app/public/photos'), $file_name);

            // Cek apakah sudah ada foto sebelumnya
            $existingDoc = Document::where('user_id', $id)->where('type', 'upload_foto')->first();

            if ($existingDoc) {
                // Hapus file lama
                $oldPath = storage_path('app/public/' . $existingDoc->document);
                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }
                // Update record
                $existingDoc->update([
                    'name'     => $request->input('full_name'),
                    'document' => 'photos/' . $file_name,
                ]);
            } else {
                // Buat record baru
                Document::create([
                    'name'     => $request->input('full_name'),
                    'type'     => 'upload_foto',
                    'document' => 'photos/' . $file_name,
                    'user_id'  => $id,
                ]);
            }

            // Update role user
            $user->syncRoles('akun_isi_formulir');

            return redirect()->route('student.home')->with('success', 'Data berhasil disimpan');
        } catch (\Exception $e) {
            \Log::error('Student store failed for user ' . $id . ': ' . $e->getMessage());
            return back()->with('error', 'Terjadi kesalahan saat menyimpan data');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Student $student)
    {
        $foto = Document::where('user_id', $student->user->id)->where('type', 'upload_foto')->first();
        // dd($foto);
        return view('admin.student.show', compact('student', 'foto'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Student $student)
    {
        return view('admin.student.edit', compact('student'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Student $student)
    {
        $validated = $request->validate([
            'full_name'   => 'required|string|max:255',
            'nick_name'   => 'required|string|max:100',
            'nik'         => 'required|string|max:20',
            'kk'          => 'required|string|max:20',
            'school_origin' => 'required|string|max:255',
            'school_address' => 'nullable|string|max:255',
            'school_nisn' => 'nullable|string|max:20',
            'gender'      => 'required|string',
            'place_birth' => 'required|string|max:100',
            'date_birth'  => 'required|date',
            'branch'      => 'required|string|in:sditharum_1,sditharum_2',
            'address'     => 'nullable|string',
            'rtrw'        => 'nullable|string|max:20',
            'postalcode'  => 'nullable|string|max:10',
            'desa'        => 'nullable|string|max:100',
            'kecamatan'   => 'nullable|string|max:100',
            'kota'        => 'nullable|string|max:100',
            'provinsi'    => 'nullable|string|max:100',
            'special_needs' => 'nullable|string|max:255',
            'is_hyperactive' => 'nullable|string|in:Ya,Tidak',
            'is_difficult_focus' => 'nullable|string|in:Ya,Tidak',
            'is_impulse_control' => 'nullable|string|in:Ya,Tidak',
            'is_extreme_tantrum' => 'nullable|string|in:Ya,Tidak',
            'needs_shadow_teacher' => 'nullable|string|in:Ya,Tidak',
            'saudara_kandung_di_sdit' => 'nullable|string|in:Ya,Tidak',
            'saudara_count' => 'nullable|integer|min:1|max:10',
            'saudara_names' => 'nullable|string|max:255',
            'living'      => 'nullable|string|max:100',
            'dad'         => 'nullable|string|max:255',
            'dad_edu'     => 'nullable|string|max:100',
            'dad_occupation' => 'nullable|string|max:100',
            'dad_income'  => 'nullable|string|max:100',
            'dad_phone'   => 'nullable|string|max:20',
            'mom'         => 'nullable|string|max:255',
            'mom_edu'     => 'nullable|string|max:100',
            'mom_occupation' => 'nullable|string|max:100',
            'mom_income'  => 'nullable|string|max:100',
            'mom_phone'   => 'nullable|string|max:20',
        ]);

        $student->update($validated);

        // Sync branch ke User
        $student->user->update(['branch' => $validated['branch']]);

        return redirect()->route('student.index');
    }

    // update cost-reg
    public function update_cost(Request $request, Student $student)
    {
        $validated = $request->validate([
            'cost_category_id' => 'nullable|exists:cost_categories,id',
        ]);

        $student->update($validated);
        return redirect()->route('set.reg');
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Student $student)
    {
        $documents = Document::where('user_id', $student->user_id)
            ->where('type', 'upload_foto')
            ->first();

        if ($documents) {
            $filePath = storage_path('app/public/' . $documents->document);
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            $documents->delete();
        }

        $student->delete();

        if (request()->expectsJson()) {
            return response()->json(['success' => true, 'deleted' => true]);
        }

        return redirect()->route('student.index');
    }

    // all student
    public function studentall()
    {
        $students = Student::with(['user', 'cost_category'])->get();
        return view('admin.student.all', compact('students'));
    }

    //export student
    public function exportstudent()
    {
        return Excel::download(new StudentExport, 'pendaftar.xls');
    }

    //export re-registrasi
    public function exportreg()
    {
        return Excel::download(new RegExport, 're-registrasi.xls');
    }

    // set biaya registrasi ulang
    public function setreg()
    {
        $students = Student::with(['user', 'cost_category'])->get();
        $costs = CostCategory::all();
        return view('admin.setcostreg.index', compact('students', 'costs'));
    }

    // handle card
    public function card()
    {
        $cards = Student::with(['user.document'])->get();
        return view('admin.student.card', compact('cards'));
    }

    private function formatToIndonesian(Carbon $date)
    {
        $months = [
            'January' => 'Januari',
            'February' => 'Februari',
            'March' => 'Maret',
            'April' => 'April',
            'May' => 'Mei',
            'June' => 'Juni',
            'July' => 'Juli',
            'August' => 'Agustus',
            'September' => 'September',
            'October' => 'Oktober',
            'November' => 'November',
            'December' => 'Desember',
        ];

        // Format dengan hari, tanggal bulan tahun jam:menit
        $formatted = $date->format('l, d F Y H:i');

        // Ganti nama bulan Inggris ke Indonesia
        foreach ($months as $en => $id) {
            $formatted = str_replace($en, $id, $formatted);
        }

        // Ganti nama hari Inggris ke Indonesia
        $days = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];

        foreach ($days as $en => $id) {
            $formatted = str_replace($en, $id, $formatted);
        }

        return $formatted . ' WIB';
    }

    // undur diri
    public function undurdiri()
    {
        $users = User::role('akun_mengundurkan_diri')->get();
        return view('admin.student.undur', compact('users'));
    }
    // handle dari user //
    public function home()
    {
        $user = Auth::user();
        $timeline = Timeline::where('name', 'Pengumuman Hasil SPMB')->first();

        // Tanggal dari database format Indonesia, convert ke English dulu
        $indonesianMonths = [
            'Januari' => 'January',
            'Februari' => 'February',
            'Maret' => 'March',
            'April' => 'April',
            'Mei' => 'May',
            'Juni' => 'June',
            'Juli' => 'July',
            'Agustus' => 'August',
            'September' => 'September',
            'Oktober' => 'October',
            'November' => 'November',
            'Desember' => 'December',
        ];
        $dateStr = $timeline->date;
        // Hapus nama hari di awal (Jumat, Senin, dll)
        $dateStr = preg_replace('/^[A-Za-z]+,\s*/', '', $dateStr);
        // Hapus WIB/WITA di akhir
        $dateStr = preg_replace('/\s*(WIB|WITA|WIT)\s*$/', '', $dateStr);
        $englishDate = strtr($dateStr, $indonesianMonths);
        $tanggal_pengumuman = Carbon::parse($englishDate);
        $today = Carbon::now();

        // Format untuk tampilan di view (ke format Indonesia)
        $pengumuman = $this->formatToIndonesian($tanggal_pengumuman);

        return view('student.home', compact('pengumuman', 'today', 'tanggal_pengumuman'));
    }

    public function studentprofil()
    {
        $id = Auth::user()->id;
        $student = Student::where('user_id', $id)->first();
        if (!$student) {
            return redirect()->route('student.create')->with('error', 'Silakan isi formulir pendaftaran terlebih dahulu');
        }
        $data = Document::where('user_id', $id)->where('type', 'upload_foto')->first();
        return view('student.profile', compact('student', 'data'));
    }

    public function studentcost()
    {
        $id = Auth::user()->id;
        $student = Student::where('user_id', $id)->get()->first();
        $date_cost = Timeline::where('name', 'Pembayaran Daftar Ulang')->first();
        // dd($students);
        return view('student.costreg', compact('student', 'date_cost'));
    }

    public function nonactive()
    {
        $user = Auth::user();
        return view('student.nonactive', compact('user'));
    }
}
