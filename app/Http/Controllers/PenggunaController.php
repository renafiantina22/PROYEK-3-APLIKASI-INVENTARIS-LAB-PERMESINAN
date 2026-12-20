<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Kajur;
use App\Models\Kalab;
use App\Models\Peminjam;
use App\Models\PeranPengguna;
use App\Models\PlpTeknisi;
use App\Models\User;
use App\Services\LogAktivitasService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public function __construct(private readonly LogAktivitasService $logAktivitasService) {}

    private const ROLE_OPTIONS = [
        'admin' => 'Admin',
        'plp_teknisi' => 'PLP / Teknisi',
        'kalab' => 'Kalab',
        'kajur' => 'Kajur',
        'peminjam' => 'Peminjam',
    ];

    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'semua');
        if (! in_array($tab, ['semua', 'staf', 'peminjam'], true)) {
            $tab = 'semua';
        }

        $query = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'Semua');

        $users = User::with(['peran', 'peminjam'])
            ->when($tab === 'staf', fn ($q) => $q->whereIn('tipe_akun', ['admin', 'plp_teknisi', 'kalab', 'kajur']))
            ->when($tab === 'peminjam', fn ($q) => $q->where('tipe_akun', 'peminjam'))
            ->when($query !== '', function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('name', 'like', "%{$query}%")
                        ->orWhere('username', 'like', "%{$query}%")
                        ->orWhere('email', 'like', "%{$query}%")
                        ->orWhereHas('peminjam', function ($pq) use ($query) {
                            $pq->where('identitas_terminal', 'like', "%{$query}%")
                                ->orWhere('keterangan_terminal', 'like', "%{$query}%");
                        });
                });
            })
            ->when(in_array($status, ['Aktif', 'Nonaktif'], true), fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE tipe_akun WHEN 'admin' THEN 1 WHEN 'plp_teknisi' THEN 2 WHEN 'kalab' THEN 3 WHEN 'kajur' THEN 4 ELSE 5 END")
            ->orderBy('name')
            ->get();

        return view('pengguna.index', [
            'users' => $users,
            'tab' => $tab,
            'query' => $query,
            'status' => $status,
            'counts' => [
                'semua' => User::count(),
                'staf' => User::whereIn('tipe_akun', ['admin', 'plp_teknisi', 'kalab', 'kajur'])->count(),
                'peminjam' => User::where('tipe_akun', 'peminjam')->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('pengguna.create', [
            'roleOptions' => self::ROLE_OPTIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $isPeminjam = $request->input('tipe_akun') === 'peminjam';

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'tipe_akun' => ['required', Rule::in(array_keys(self::ROLE_OPTIONS))],
            'status' => ['required', Rule::in(['Aktif', 'Nonaktif'])],
        ];

        if ($isPeminjam) {
            $rules['identitas_terminal'] = ['required', 'string', 'max:50', 'unique:peminjam,identitas_terminal'];
            $rules['keterangan_terminal'] = ['nullable', 'string', 'max:120'];
        }

        $validated = $request->validate($rules);

        $user = DB::transaction(function () use ($validated, $request) {
            $peranId = PeranPengguna::where('kode', $validated['tipe_akun'])->value('id');

            $created = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => ($validated['email'] ?? '') !== '' ? $validated['email'] : null,
                'password' => $validated['password'],
                'tipe_akun' => $validated['tipe_akun'],
                'peran_id' => $peranId,
                'status' => $validated['status'],
            ]);

            $this->syncSpecialization($created, $validated);
            $this->logAktivitasService->catat(
                $request->user(),
                'Menambahkan akun ' . $created->username . ' dengan peran ' . $created->roleLabel()
            );

            return $created;
        });

        return redirect()->route('pengguna.index')
            ->with('success', "Akun {$user->name} berhasil ditambahkan.");
    }

    public function edit(User $pengguna): View|RedirectResponse
    {
        if ($pengguna->id === Auth::id()) {
            return redirect()->route('pengguna.index')
                ->with('error', 'Akun yang sedang login tidak dapat diedit.');
        }

        $pengguna->load(['peran', 'peminjam']);

        return view('pengguna.edit', [
            'pengguna' => $pengguna,
            'roleOptions' => self::ROLE_OPTIONS,
            'isSelf' => false,
        ]);
    }

    public function update(Request $request, User $pengguna): RedirectResponse
    {
        if ($pengguna->id === Auth::id()) {
            return redirect()->route('pengguna.index')
                ->with('error', 'Akun yang sedang login tidak dapat diedit.');
        }

        $pengguna->load('peminjam');
        $usernameSebelumnya = $pengguna->username;
        $namaSebelumnya = $pengguna->name;
        $roleSebelumnya = $pengguna->tipe_akun;
        $labelRoleSebelumnya = $pengguna->roleLabel();
        $statusSebelumnya = $pengguna->status;
        $isPeminjam = $request->input('tipe_akun') === 'peminjam';

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($pengguna->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($pengguna->id)],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'tipe_akun' => ['required', Rule::in(array_keys(self::ROLE_OPTIONS))],
            'status' => ['required', Rule::in(['Aktif', 'Nonaktif'])],
        ];

        if ($isPeminjam) {
            $rules['identitas_terminal'] = [
                'required',
                'string',
                'max:50',
                Rule::unique('peminjam', 'identitas_terminal')->ignore($pengguna->peminjam?->id),
            ];
            $rules['keterangan_terminal'] = ['nullable', 'string', 'max:120'];
        }

        $validated = $request->validate($rules);

        if (
            $this->isLastActiveAdmin($pengguna)
            && ($validated['tipe_akun'] !== 'admin' || $validated['status'] !== 'Aktif')
        ) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Minimal harus ada satu akun Admin berstatus Aktif yang tersisa.');
        }

        try {
            DB::transaction(function () use ($pengguna, $validated, $request, $usernameSebelumnya, $namaSebelumnya, $roleSebelumnya, $labelRoleSebelumnya, $statusSebelumnya) {
                $peranId = PeranPengguna::where('kode', $validated['tipe_akun'])->value('id');

                $payload = [
                    'name' => $validated['name'],
                    'username' => $validated['username'],
                    'email' => ($validated['email'] ?? '') !== '' ? $validated['email'] : null,
                    'tipe_akun' => $validated['tipe_akun'],
                    'peran_id' => $peranId,
                    'status' => $validated['status'],
                ];

                if (! empty($validated['password'])) {
                    $payload['password'] = $validated['password'];
                }

                $pengguna->update($payload);
                $this->syncSpecialization($pengguna, $validated);
                $pengguna->unsetRelation('peran');
                $perubahan = [];
                if ($roleSebelumnya !== $pengguna->tipe_akun) {
                    $perubahan[] = "role berubah dari {$labelRoleSebelumnya} menjadi {$pengguna->roleLabel()}";
                }
                if ($namaSebelumnya !== $pengguna->name) {
                    $perubahan[] = "nama berubah menjadi {$pengguna->name}";
                }
                if ($usernameSebelumnya !== $pengguna->username) {
                    $perubahan[] = "username berubah menjadi {$pengguna->username}";
                }
                if ($statusSebelumnya !== $pengguna->status) {
                    $perubahan[] = "status berubah menjadi {$pengguna->status}";
                }
                if (! empty($validated['password'])) {
                    $perubahan[] = 'kata sandi diperbarui';
                }
                if ($perubahan !== []) {
                    $this->logAktivitasService->catat(
                        $request->user(),
                        'Mengubah akun ' . $usernameSebelumnya . ': ' . implode('; ', $perubahan)
                    );
                }
            });
        } catch (QueryException) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Peran pengguna tidak dapat diubah karena akun ini masih terhubung dengan data laporan atau transaksi.');
        }

        return redirect()->route('pengguna.index')
            ->with('success', "Data pengguna {$pengguna->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, User $pengguna): RedirectResponse
    {
        if ($pengguna->id === Auth::id()) {
            return redirect()->route('pengguna.index')
                ->with('error', 'Akun yang sedang digunakan tidak dapat dinonaktifkan.');
        }

        if ($this->isLastActiveAdmin($pengguna)) {
            return redirect()->route('pengguna.index')
                ->with('error', 'Minimal harus ada satu akun Admin berstatus Aktif yang tersisa.');
        }

        DB::transaction(function () use ($pengguna, $request): void {
            $pengguna->status = $pengguna->status === 'Aktif' ? 'Nonaktif' : 'Aktif';
            $pengguna->save();
            $this->logAktivitasService->catat(
                $request->user(),
                'Mengubah status akun ' . $pengguna->username . ' menjadi ' . $pengguna->status
            );
        });

        return redirect()->route('pengguna.index')
            ->with('success', "Status akun {$pengguna->name} diubah menjadi {$pengguna->status}.");
    }

    public function destroy(Request $request, User $pengguna): RedirectResponse
    {
        if ($pengguna->id === Auth::id()) {
            return redirect()->route('pengguna.index')
                ->with('error', 'Akun yang sedang digunakan tidak dapat dihapus.');
        }

        if ($this->isLastActiveAdmin($pengguna)) {
            return redirect()->route('pengguna.index')
                ->with('error', 'Akun Admin aktif terakhir tidak dapat dihapus.');
        }

        $nama = $pengguna->name;

        try {
            DB::transaction(function () use ($pengguna, $nama, $request): void {
                $this->logAktivitasService->catat(
                    $request->user(),
                    'Menghapus akun ' . $pengguna->username . ' (' . $nama . ')'
                );
                $pengguna->delete();
            });
        } catch (QueryException) {
            return redirect()->route('pengguna.index')
                ->with('error', 'Akun pengguna tidak dapat dihapus karena masih memiliki riwayat laporan atau transaksi terkait.');
        }

        return redirect()->route('pengguna.index')
            ->with('success', "Akun {$nama} berhasil dihapus.");
    }

    /**
     * Memeriksa apakah akun target merupakan satu-satunya Admin berstatus Aktif yang tersisa.
     */
    private function isLastActiveAdmin(User $pengguna): bool
    {
        if ($pengguna->tipe_akun !== 'admin' || $pengguna->status !== 'Aktif') {
            return false;
        }

        return User::where('tipe_akun', 'admin')
            ->where('status', 'Aktif')
            ->whereKeyNot($pengguna->id)
            ->doesntExist();
    }

    private function syncSpecialization(User $user, array $validated): void
    {
        $role = $validated['tipe_akun'];

        if ($role !== 'admin') {
            Admin::where('user_id', $user->id)->delete();
        }
        if ($role !== 'plp_teknisi') {
            PlpTeknisi::where('user_id', $user->id)->delete();
        }
        if ($role !== 'kalab') {
            Kalab::where('user_id', $user->id)->delete();
        }
        if ($role !== 'kajur') {
            Kajur::where('user_id', $user->id)->delete();
        }
        if ($role !== 'peminjam') {
            Peminjam::where('user_id', $user->id)->delete();
        }

        match ($role) {
            'admin' => Admin::firstOrCreate(['user_id' => $user->id]),
            'plp_teknisi' => PlpTeknisi::firstOrCreate(['user_id' => $user->id]),
            'kalab' => Kalab::firstOrCreate(['user_id' => $user->id]),
            'kajur' => Kajur::firstOrCreate(['user_id' => $user->id]),
            'peminjam' => Peminjam::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'identitas_terminal' => $validated['identitas_terminal'],
                    'keterangan_terminal' => ($validated['keterangan_terminal'] ?? '') !== '' ? $validated['keterangan_terminal'] : null,
                ]
            ),
        };
    }
}
