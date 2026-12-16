<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoomRequest;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** CRUD ruang. Akses dibatasi middleware 'role:pengelola' di routes/web.php. */
class RoomController extends Controller
{
    public function index(): View
    {
        $rooms = Room::withCount('reservations')->orderBy('nama')->paginate(10);

        return view('rooms.index', compact('rooms'));
    }

    public function create(): View
    {
        return view('rooms.create');
    }

    public function store(RoomRequest $request): RedirectResponse
    {
        Room::create($this->payload($request));

        return redirect()->route('rooms.index')->with('success', 'Ruang berhasil ditambahkan.');
    }

    public function edit(Room $room): View
    {
        return view('rooms.edit', compact('room'));
    }

    public function update(RoomRequest $request, Room $room): RedirectResponse
    {
        $room->update($this->payload($request));

        return redirect()->route('rooms.index')->with('success', 'Data ruang berhasil diperbarui.');
    }

    public function destroy(Request $request, Room $room): RedirectResponse
    {
        if ($room->reservations()->exists()) {
            return back()->withErrors([
                'ruang' => 'Ruang memiliki riwayat reservasi sehingga tidak dapat dihapus. Nonaktifkan ruang ini sebagai gantinya.',
            ]);
        }

        $room->delete();

        return redirect()->route('rooms.index')->with('success', 'Ruang berhasil dihapus.');
    }

    private function payload(RoomRequest $request): array
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active'); // checkbox tidak terkirim saat tidak dicentang

        return $data;
    }
}
