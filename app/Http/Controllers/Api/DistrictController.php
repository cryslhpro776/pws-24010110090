<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DistrictRequest;
use App\Http\Resources\DistrictResource;
use App\Models\City;
use App\Models\District;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;

class DistrictController extends Controller
{
    /**
     * Daftar district
     *
     * Mengembalikan district per halaman (10 data), diurutkan berdasarkan code.
     * Semua user yang login boleh memakai endpoint ini.
     */
    #[QueryParameter('page', description: 'Nomor halaman', type: 'int', default: 1)]
    public function index()
    {
        return DistrictResource::collection(District::orderBy('code')->paginate(10));
    }

    /**
     * Daftar district di satu city
     *
     * Paginasi dan urutan sama seperti daftar district. City yang tidak ada dibalas 404.
     * Semua user yang login boleh memakai endpoint ini.
     */
    #[QueryParameter('page', description: 'Nomor halaman', type: 'int', default: 1)]
    public function byCity(City $city)
    {
        return DistrictResource::collection($city->districts()->orderBy('code')->paginate(10));
    }

    /**
     * Tambah district
     *
     * Hanya untuk admin dan operator. Kode district harus unik.
     */
    public function store(DistrictRequest $request)
    {
        $district = District::create($request->validated());

        return (new DistrictResource($district))->response()->setStatusCode(201);
    }

    /**
     * Detail district
     *
     * Menyertakan data city induknya. Semua user yang login boleh memakai endpoint ini.
     */
    public function show(District $district)
    {
        $district->load('city');

        return new DistrictResource($district);
    }

    /**
     * Ubah district
     *
     * Hanya untuk admin dan operator. PUT wajib mengirim semua field, PATCH boleh sebagian.
     */
    public function update(DistrictRequest $request, District $district)
    {
        $district->update($request->validated());

        return new DistrictResource($district);
    }

    /**
     * Hapus district
     *
     * Hanya untuk admin dan operator. Data tidak benar-benar dihapus (soft delete).
     */
    public function destroy(District $district)
    {
        $district->delete();

        return response()->noContent();
    }

    /**
     * Pulihkan district
     *
     * Hanya untuk admin. Memulihkan district yang sudah dihapus (soft delete).
     */
    #[Response(404, 'District tidak ditemukan atau tidak dalam keadaan terhapus', type: 'array{message: string}')]
    #[Response(409, 'City dari district ini sudah dihapus', type: 'array{message: string}')]
    public function restore(int $id)
    {
        $district = District::onlyTrashed()->findOrFail($id);
        abort_if(! $district->city()->exists(), 409, 'City is deleted.');
        $district->restore();

        return new DistrictResource($district);
    }
}