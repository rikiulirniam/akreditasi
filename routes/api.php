<?php

use App\Http\Controllers\Api\Akreditasi\DataSummaryController;
use App\Http\Controllers\Api\Akreditasi\MappingTimAkreditasiController;
use App\Http\Controllers\Api\Akreditasi\ProjectAkreditasiController;
use App\Http\Controllers\Api\Akreditasi\SelfAssessmentController;
use App\Http\Controllers\Api\Akreditasi\TemplateNarasiController;
use App\Http\Controllers\Api\Akreditasi\TemplateNarasiIndikatorController;
use App\Http\Controllers\Api\CompositeProjectController;
use App\Http\Controllers\Api\Dashboard\DashboardProgressController;
use App\Http\Controllers\Api\ExternalApiController;
use App\Http\Controllers\Api\Master\IndikatorController;
use App\Http\Controllers\Api\Master\InstrumenController;
use App\Http\Controllers\Api\Master\JenisPembiayaanController;
use App\Http\Controllers\Api\Master\JenjangController;
use App\Http\Controllers\Api\Master\KriteriaController;
use App\Http\Controllers\Api\Master\LembagaAkreditasiController;
use App\Http\Controllers\Api\Master\RubrikController;
use App\Http\Controllers\Api\Master\SubkriteriaController;
use App\Http\Controllers\Api\Master\VersiInstrumenController;
use App\Http\Controllers\Api\NarasiIndikatorController;
use App\Http\Controllers\Api\NarasiSubkriteriaController;
use App\Http\Controllers\Api\Sarpras\DataSaranaProdiController;
use App\Http\Controllers\Api\Sarpras\DataSarprasProdiController;
use App\Http\Controllers\Api\Spmi\EvidenceSpmiController;
use App\Http\Controllers\Api\Spmi\SpmiAuditController;
use App\Services\External\ProdiApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (Version 1 - Protected by JWT & Role-Based Access Control)
|--------------------------------------------------------------------------
| Seluruh endpoint REST API di bawah diproteksi oleh middleware JWT (jwt.auth)
| dan pembagian hak akses per role (administrator, kaprodi, dosen).
*/

Route::prefix('v1')->middleware('jwt.auth')->group(function () {

    Route::prefix('external')->middleware('role:administrator,kaprodi,dosen')->group(function () {

        Route::get('prodi', function (ProdiApiService $prodiService) {
            return response()->json([
                'success' => true,
                'message' => 'Daftar program studi berhasil diambil.',
                'data' => $prodiService->getAllProdi(),
                'errors' => null,
            ]);
        });

        Route::get('prodi/default', function (ProdiApiService $prodiService) {
            return response()->json([
                'success' => true,
                'message' => 'Program studi default (TRK) berhasil diambil.',
                'data' => $prodiService->getDefaultProdi(),
                'errors' => null,
            ]);
        });

        // B1: Ambil Data Profil Dosen & DTPS (API Kelompok 2)
        Route::get('dosen', [ExternalApiController::class, 'getDosen']);

        // B2: Ambil Data Agregat Riset, PkM, Publikasi & Hibah (API Kelompok 2)
        Route::get('tridharma-summary', [ExternalApiController::class, 'getTridharmaSummary']);
    });

    // Profil pengguna terautentikasi (semua role yang valid)
    Route::get('auth/me', function (Request $request) {
        return response()->json([
            'success' => true,
            'message' => 'Profil pengguna terautentikasi berhasil diambil.',
            'data' => [
                'user' => $request->user(),
            ],
            'errors' => null,
        ]);
    });

    /*
    |--------------------------------------------------------------------------
    | 1. Modul Master Data & Static Instrument
    |--------------------------------------------------------------------------
    | Read (GET): Semua role (administrator, kaprodi, dosen)
    | Hasil Audit Rute & Clean Data:
    | - Endpoint form input manual Lembar Evaluasi Diri Prodi dan rubrik bertingkat
    |   dinamis telah ditiadakan agar konsisten dengan data riil API & SPMI.
    | - Instrumen dikunci statis pada LAM-INFOKOM 2.1 TRK: GET instrumen/active-static
    | Read (GET): Semua role (administrator, kaprodi, reviewer, dosen)
    | Write/Modify (POST, PUT, DELETE): Khusus administrator
    */
    Route::prefix('master')->group(function () {
        // Read-only untuk kebutuhan instrumen semua role
        Route::middleware('role:administrator,kaprodi,dosen')->group(function () {
            Route::get('lembaga-akreditasi', [LembagaAkreditasiController::class, 'index']);
            Route::get('lembaga-akreditasi/{id}', [LembagaAkreditasiController::class, 'show']);

            Route::get('versi-instrumen', [VersiInstrumenController::class, 'index']);
            Route::get('versi-instrumen/{id}', [VersiInstrumenController::class, 'show']);

            // Struktur instrumen aktif statis LAM-INFOKOM 2.1 TRK
            Route::get('instrumen/active-static', [InstrumenController::class, 'getActiveStatic']);
            Route::get('instrumen', [InstrumenController::class, 'index']);
            Route::get('instrumen/{id}/hierarchy', [InstrumenController::class, 'getHierarchy']);
            Route::get('instrumen/{id}', [InstrumenController::class, 'show']);

            Route::get('jenjang', [JenjangController::class, 'index']);
            Route::get('jenjang/{id}', [JenjangController::class, 'show']);

            Route::get('kriteria', [KriteriaController::class, 'index']);
            Route::get('kriteria/{id}', [KriteriaController::class, 'show']);

            Route::get('subkriteria', [SubkriteriaController::class, 'index']);
            Route::get('subkriteria/{id}', [SubkriteriaController::class, 'show']);

            Route::get('indikator', [IndikatorController::class, 'index']);
            Route::get('indikator/{id}', [IndikatorController::class, 'show']);

            Route::get('rubrik', [RubrikController::class, 'index']);
            Route::get('rubrik/{id}', [RubrikController::class, 'show']);

            Route::get('jenis-pembiayaan', [JenisPembiayaanController::class, 'index']);
            Route::get('jenis-pembiayaan/{id}', [JenisPembiayaanController::class, 'show']);
        });

        // Write operations: Khusus Administrator
        Route::middleware('role:administrator')->group(function () {
            Route::apiResource('lembaga-akreditasi', LembagaAkreditasiController::class)->except(['index', 'show']);
            Route::patch('versi-instrumen/{id}/aktifkan', [VersiInstrumenController::class, 'aktifkan']);
            Route::apiResource('versi-instrumen', VersiInstrumenController::class)->except(['index', 'show']);
            Route::apiResource('instrumen', InstrumenController::class)->except(['index', 'show']);
            Route::apiResource('jenjang', JenjangController::class)->except(['index', 'show']);
            Route::apiResource('kriteria', KriteriaController::class)->except(['index', 'show']);
            Route::apiResource('subkriteria', SubkriteriaController::class)->except(['index', 'show']);
            Route::apiResource('indikator', IndikatorController::class)->except(['index', 'show']);
            Route::apiResource('rubrik', RubrikController::class)->except(['index', 'show']);
            Route::apiResource('jenis-pembiayaan', JenisPembiayaanController::class)->except(['index', 'show']);
        });
    });

    // Direct alias endpoint untuk akses master instrumen & kriteria tanpa prefix /master/
    Route::middleware('role:administrator,kaprodi,dosen')->group(function () {
        Route::get('versi-instrumen', [VersiInstrumenController::class, 'index']);
        Route::get('versi-instrumen/{id}', [VersiInstrumenController::class, 'show']);

        Route::get('instrumen/active-static', [InstrumenController::class, 'getActiveStatic']);
        Route::get('instrumen', [InstrumenController::class, 'index']);
        Route::get('instrumen/{id}/hierarchy', [InstrumenController::class, 'getHierarchy']);
        Route::get('instrumen/{id}', [InstrumenController::class, 'show']);

        Route::get('kriteria', [KriteriaController::class, 'index']);
        Route::get('kriteria/{id}', [KriteriaController::class, 'show']);

        Route::get('subkriteria', [SubkriteriaController::class, 'index']);
        Route::get('subkriteria/{id}', [SubkriteriaController::class, 'show']);

        Route::get('indikator', [IndikatorController::class, 'index']);
        Route::get('indikator/{id}', [IndikatorController::class, 'show']);

        Route::get('rubrik', [RubrikController::class, 'index']);
        Route::get('rubrik/{id}', [RubrikController::class, 'show']);
    });

    /*
    |--------------------------------------------------------------------------
    | 2. Modul Akreditasi
    |--------------------------------------------------------------------------
    | Project Akreditasi:
    |   - Read (GET): administrator, kaprodi, dosen
    |   - Write (POST, PUT, DELETE): administrator, kaprodi
    | Mapping Tim Akreditasi:
    |   - Read (GET): administrator, kaprodi, dosen
    |   - Write (POST, DELETE): administrator, kaprodi
    | Self Assessment / Penilaian (dikelola Kaprodi):
    |   - Read (GET): administrator, kaprodi
    |   - Write (POST, DELETE penilaian): administrator, kaprodi
    */
    // Project Akreditasi
    Route::middleware('role:administrator,kaprodi,dosen')->group(function () {
        Route::get('projects', [ProjectAkreditasiController::class, 'index']);
        Route::get('projects/{id}', [ProjectAkreditasiController::class, 'show']);
        Route::get('projects/{id}/mapping-tim', [ProjectAkreditasiController::class, 'getMappingTim']);
        Route::get('projects/{id}/placeholder-modules', [MappingTimAkreditasiController::class, 'getPlaceholderModules']);
        Route::get('projects/{id}/review-summary', [SelfAssessmentController::class, 'reviewSummary']);
        Route::get('projects/{id}/scoring-result', [SelfAssessmentController::class, 'scoringResult']);
        Route::get('projects/{id}/dashboard-progress', [DashboardProgressController::class, 'dashboardProgress']);
        Route::get('projects/{id}/validation-overview', [DashboardProgressController::class, 'validationOverview']);
        Route::get('projects/{id}/readiness', [DashboardProgressController::class, 'readiness']);
        Route::get('projects/{id}/composite-overview', [CompositeProjectController::class, 'overview']);
        Route::get('projects/{id}/data-summary', [DataSummaryController::class, 'show']);
        // DEPRECATED (D4): dipertahankan untuk project Sarjana Terapan lama.
        Route::get('projects/{id}/subkriteria/{subkriteriaId}/narasi-template', [NarasiSubkriteriaController::class, 'showTemplate']);
        Route::get('projects/{id}/indicators/{indicatorId}/evidence', [DashboardProgressController::class, 'showEvidence']);

        // Instrumen Sarjana 2.1 — narasi dan evidence per indikator/butir.
        Route::get('projects/{id}/indicators/{indicatorId}/narasi-template', [NarasiIndikatorController::class, 'showTemplate']);
        Route::get('projects/{id}/indicators/{indicatorId}/auto-evidence', [DashboardProgressController::class, 'showIndicatorAutoEvidence']);
        // Evidence PIC: dosen hanya jika PJ/PIC butir ini (dicek di controller).
        Route::put('projects/{id}/indicators/{indicatorId}/evidence', [DashboardProgressController::class, 'storeEvidence']);
        Route::delete('projects/{id}/indicators/{indicatorId}/evidence/{evidenceId}', [DashboardProgressController::class, 'destroyEvidence']);
        Route::get('projects/{id}/scoring-simulation', [ProjectAkreditasiController::class, 'scoringSimulation']);
    });

    // Daftar indikator per project untuk halaman penilaian/reviewer (read-only).
    Route::get('projects/{id}/indicators', [ProjectAkreditasiController::class, 'indicators'])
        ->middleware('role:administrator,kaprodi,reviewer,dosen');

    // Update status project akreditasi: PATCH khusus Kaprodi, PUT untuk Administrator & Kaprodi
    Route::patch('projects/{id}/status', [ProjectAkreditasiController::class, 'updateStatus'])
        ->middleware('role:kaprodi');
    Route::put('projects/{id}/status', [ProjectAkreditasiController::class, 'updateStatus'])
        ->middleware('role:administrator,kaprodi');

    Route::middleware('role:administrator,kaprodi')->group(function () {
        Route::post('projects/quick-create', [DashboardProgressController::class, 'quickCreate']);
        Route::post('projects', [ProjectAkreditasiController::class, 'store']);
        Route::put('projects/{id}', [ProjectAkreditasiController::class, 'update']);
        Route::patch('projects/{id}', [ProjectAkreditasiController::class, 'update']);
        Route::delete('projects/{id}', [ProjectAkreditasiController::class, 'destroy']);

        Route::post('projects/{id}/mapping-tim', [ProjectAkreditasiController::class, 'storeMappingTim']);
        Route::post('mapping-tim', [MappingTimAkreditasiController::class, 'store']);
        Route::delete('mapping-tim/{id}', [MappingTimAkreditasiController::class, 'destroy']);
    });

    // DEPRECATED (D4): narasi lama per subkriteria masih dipertahankan.
    Route::put('projects/{id}/subkriteria/{subkriteriaId}/narasi', [NarasiSubkriteriaController::class, 'store'])
        ->middleware('role:administrator,kaprodi,dosen');

    // PUT narasi indikator menerima narasi_pic, evidences[]/link_evidence, dan catatan_revisi;
    // controller membatasi dosen pada mapping PJ/PIC dan menolak kalimat_otomatis (409).
    Route::put('projects/{id}/indicators/{indicatorId}/narasi', [NarasiIndikatorController::class, 'store'])
        ->middleware('role:administrator,kaprodi,dosen');
    Route::put('projects/{id}/indicators/{indicatorId}/validasi', [DashboardProgressController::class, 'updateValidation'])
        ->middleware('role:administrator,kaprodi');

    Route::middleware('role:administrator,kaprodi')->group(function () {
        // Kontrak baru: template narasi-level indikator, tanpa memilih template manual.
        Route::get('narasi-templates/resolve', [TemplateNarasiIndikatorController::class, 'resolve']);
        Route::apiResource('narasi-templates', TemplateNarasiIndikatorController::class);
        // DEPRECATED (D4): template lama per subkriteria masih dipertahankan.
        Route::apiResource('narasi-templates-subkriteria', TemplateNarasiController::class);
        Route::apiResource('narasi-indikator-templates', TemplateNarasiIndikatorController::class);

        Route::post('projects/{id}/auto-evidence/attach', [DashboardProgressController::class, 'attachAutoEvidence']);
        Route::post('projects/{id}/auto-evidence/refresh', [DashboardProgressController::class, 'refreshAutoEvidence']);
    });

    Route::get('mapping-tim', [MappingTimAkreditasiController::class, 'index'])
        ->middleware('role:administrator,kaprodi,dosen');

    // Endpoint khusus Dosen: daftar butir indikator yang ditugaskan ke dosen login
    Route::get('dosen/my-assignments', [MappingTimAkreditasiController::class, 'getMyAssignments'])
        ->middleware('role:dosen,kaprodi,administrator');

    // Self Assessment / Penilaian Mandiri (Kaprodi & Administrator — Reviewer dilebur ke Kaprodi)
    Route::middleware('role:administrator,kaprodi')->group(function () {
        Route::get('self-assessment', [SelfAssessmentController::class, 'index']);
        Route::get('self-assessment/{id}', [SelfAssessmentController::class, 'show']);
        Route::post('self-assessment', [SelfAssessmentController::class, 'storeOrUpdate']);
        Route::delete('self-assessment/{id}', [SelfAssessmentController::class, 'destroy']);
    });

    Route::middleware('role:administrator,kaprodi')->group(function () {
        Route::put('self-assessment/{id}/penjelasan-prodi', [SelfAssessmentController::class, 'penjelasanProdi']);
        Route::patch('self-assessment/{id}/penjelasan-prodi', [SelfAssessmentController::class, 'penjelasanProdi']);
        Route::put('self-assessment/{id}/verifikasi-bukti', [SelfAssessmentController::class, 'verifikasiBukti']);
    });

    /*
    |--------------------------------------------------------------------------
    | 3. Modul SPMI & Audit
    |--------------------------------------------------------------------------
    | Read (GET): administrator, kaprodi, dosen
    | Write (POST, PUT, DELETE, Tindak Lanjut): administrator, kaprodi
    */
    Route::middleware('role:administrator,kaprodi')->group(function () {
        Route::get('spmi-audit', [SpmiAuditController::class, 'index']);
        Route::get('spmi-audit/{id}', [SpmiAuditController::class, 'show']);
    });

    Route::middleware('role:administrator,kaprodi')->group(function () {
        Route::post('spmi-audit', [SpmiAuditController::class, 'store']);
        Route::put('spmi-audit/{id}', [SpmiAuditController::class, 'update']);
        Route::patch('spmi-audit/{id}', [SpmiAuditController::class, 'update']);
        Route::delete('spmi-audit/{id}', [SpmiAuditController::class, 'destroy']);
        Route::put('spmi-audit/{id}/tindak-lanjut', [SpmiAuditController::class, 'updateTindakLanjut']);
        Route::patch('spmi-audit/{id}/tindak-lanjut', [SpmiAuditController::class, 'updateTindakLanjut']);
    });

    // Modul Evidence SPMI (One-to-One dengan Project Akreditasi)
    Route::middleware('role:administrator,kaprodi,dosen')->group(function () {
        Route::get('evidence-spmi', [EvidenceSpmiController::class, 'show']);
        Route::post('evidence-spmi', [EvidenceSpmiController::class, 'store']);
        Route::get('projects/{id}/evidence-overview', [EvidenceSpmiController::class, 'overview']);
    });

    Route::middleware('role:administrator,kaprodi')->group(function () {
        Route::delete('evidence-spmi/{id}', [EvidenceSpmiController::class, 'destroy']);
    });

    /*
    |--------------------------------------------------------------------------
    | 4. Modul Sarana & Prasarana
    |--------------------------------------------------------------------------
    | Read (GET): administrator, kaprodi, dosen
    | Write (POST, PUT, DELETE): administrator, kaprodi
    */
    Route::middleware('role:administrator,kaprodi,dosen')->group(function () {
        Route::get('sarpras-prodi', [DataSarprasProdiController::class, 'index']);
        Route::get('sarpras-prodi/{id}', [DataSarprasProdiController::class, 'show']);
        Route::get('sarana-prodi', [DataSaranaProdiController::class, 'index']);
        Route::get('sarana-prodi/{id}', [DataSaranaProdiController::class, 'show']);
    });

    Route::middleware('role:administrator,kaprodi')->group(function () {
        Route::post('sarpras-prodi', [DataSarprasProdiController::class, 'store']);
        Route::put('sarpras-prodi/{id}', [DataSarprasProdiController::class, 'update']);
        Route::patch('sarpras-prodi/{id}', [DataSarprasProdiController::class, 'update']);
        Route::delete('sarpras-prodi/{id}', [DataSarprasProdiController::class, 'destroy']);

        Route::post('sarana-prodi', [DataSaranaProdiController::class, 'store']);
        Route::put('sarana-prodi/{id}', [DataSaranaProdiController::class, 'update']);
        Route::patch('sarana-prodi/{id}', [DataSaranaProdiController::class, 'update']);
        Route::delete('sarana-prodi/{id}', [DataSaranaProdiController::class, 'destroy']);
    });
});
