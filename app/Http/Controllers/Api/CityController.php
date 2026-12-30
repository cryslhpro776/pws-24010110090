<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CityRequest;
use App\Http\Resources\CityResource;
use App\Models\City;
use App\Models\Province;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;

class CityController extends Controller
{
    /**
     * Daftar city
     *
     * Mengembalikan city per halaman (10 data), diurutkan berdasarkan code.
     * Semua user yang login boleh memakai endpoint ini.
     */
    #[QueryParameter('page', description: 'Nomor halaman', type: 'int', default: 1)]
    public function index()
    {
        return CityResource::collection(City::orderBy('code')->paginate(10));
    }

    /**
     * Daftar city di satu province
     *
     * Paginasi dan urutan sama seperti daftar city. Province yang tidak ada dibalas 404.
     * Semua user yang login boleh memakai endpoint ini.
     */
    #[QueryParameter('page', description: 'Nomor halaman', type: 'int', default: 1)]
    public function byProvince(Province $province)
    {
        return CityResource::collection($province->cities()->orderBy('code')->paginate(10));
    }

    /**
     * Tambah city
     *
     * Hanya untuk admin dan operator. Kode city harus unik.
     */
    public function store(CityRequest $request)
    {
        $city = City::create($request->validated());

        return (new CityResource($city))->response()->setStatusCode(201);
    }

    /**
     * Detail city
     *
     * Menyertakan data province induknya. Semua user yang login boleh memakai endpoint ini.
     */
    public function show(City $city)
    {
        $city->load('province');

        return new CityResource($city);
    }

    /**
     * Ubah city
     *
     * Hanya untuk admin dan operator. PUT wajib mengirim semua field, PATCH boleh sebagian.
     */
    public function update(CityRequest $request, City $city)
    {
        $city->update($request->validated());

        return new CityResource($city);
    }

    /**
     * Hapus city
     *
     * Hanya untuk admin dan operator. Data tidak benar-benar dihapus (soft delete).
     * City yang masih punya district ditolak.
     */
    #[Response(409, 'City masih punya district', type: 'array{message: string}')]
    public function destroy(City $city)
    {
        abort_if($city->districts()->exists(), 409, 'City still has districts.');
        $city->delete();

        return response()->noContent();
    }

    /**
     * Pulihkan city
     *
     * Hanya untuk admin. Memulihkan city yang sudah dihapus (soft delete).
     */
    #[Response(404, 'City tidak ditemukan atau tidak dalam keadaan terhapus', type: 'array{message: string}')]
    #[Response(409, 'Province dari city ini sudah dihapus', type: 'array{message: string}')]
    public function restore(int $id)
    {
        $city = City::onlyTrashed()->findOrFail($id);
        abort_if(! $city->province()->exists(), 409, 'Province is deleted.');
        $city->restore();

        return new CityResource($city);
    }
}