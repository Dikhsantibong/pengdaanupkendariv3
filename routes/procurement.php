<?php

use App\Http\Controllers\ApprovalQueueController;
use App\Http\Controllers\BudgetPlanController;
use App\Http\Controllers\CoaRequestController;
use App\Http\Controllers\DocumentArchiveController;
use App\Http\Controllers\ExecutionController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\MonthlyBudgetController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PlanningController;
use App\Http\Controllers\ProcurementArchiveController;
use App\Http\Controllers\ProcurementController;
use App\Http\Controllers\Procurements\AmendmentController;
use App\Http\Controllers\Procurements\ApprovalController;
use App\Http\Controllers\Procurements\ChecklistController;
use App\Http\Controllers\Procurements\ChecklistFileController;
use App\Http\Controllers\Procurements\CompletionController;
use App\Http\Controllers\Procurements\ContractNumberController;
use App\Http\Controllers\Procurements\DeliveryOrderController;
use App\Http\Controllers\Procurements\DocumentArchiveDownloadController;
use App\Http\Controllers\Procurements\DocumentController;
use App\Http\Controllers\Procurements\ExecutionApprovalController;
use App\Http\Controllers\Procurements\FinanceController;
use App\Http\Controllers\Procurements\HandoverApprovalController;
use App\Http\Controllers\Procurements\PartnerCandidateController;
use App\Http\Controllers\Procurements\PaymentApprovalController;
use App\Http\Controllers\Procurements\PicAssignmentController;
use App\Http\Controllers\Procurements\PlanningIdentityController;
use App\Http\Controllers\Procurements\ProposalController;
use App\Http\Controllers\Procurements\StatusController;
use App\Http\Controllers\Procurements\StepController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('procurements', ProcurementController::class);

    Route::get('pengadaan-dibatalkan-dihapus', [ProcurementArchiveController::class, 'index'])
        ->name('procurements.archived.index');
    Route::post('pengadaan-dibatalkan-dihapus/{procurement}/pulihkan', [ProcurementArchiveController::class, 'restore'])
        ->withTrashed()
        ->name('procurements.archived.restore');

    Route::prefix('procurements/{procurement}')->name('procurements.')->group(function () {
        Route::put('pic', [PicAssignmentController::class, 'update'])->name('pic.update');
        Route::put('status', [StatusController::class, 'update'])->name('status.update');
        Route::put('planning-identity', [PlanningIdentityController::class, 'update'])->name('planning-identity.update');
        // Partner candidates listed in planning; one is picked in execution.
        Route::post('calon-mitra', [PartnerCandidateController::class, 'store'])->name('partner-candidates.store');
        Route::put('calon-mitra/{candidate}', [PartnerCandidateController::class, 'update'])->name('partner-candidates.update');
        Route::delete('calon-mitra/{candidate}', [PartnerCandidateController::class, 'destroy'])->name('partner-candidates.destroy');
        Route::get('calon-mitra/{candidate}/penawaran', [PartnerCandidateController::class, 'quotation'])->name('partner-candidates.quotation');
        Route::put('checklists/{checklist}', [ChecklistController::class, 'update'])->name('checklists.update');
        Route::put('checklists/{checklist}/input', [ChecklistController::class, 'updateInput'])->name('checklists.input');
        // The contract number, given in the identity by the execution side.
        Route::put('nomor-kontrak', ContractNumberController::class)->name('contract-number.update');
        Route::post('checklists/{checklist}/berkas', [ChecklistFileController::class, 'store'])->name('checklists.files.store');
        Route::get('checklists/{checklist}/berkas/{file}', [ChecklistFileController::class, 'show'])->name('checklists.files.show');
        Route::delete('checklists/{checklist}/berkas/{file}', [ChecklistFileController::class, 'destroy'])->name('checklists.files.destroy');
        // The partner's letter a Keuangan step is evidenced by, as Word.
        Route::get('checklists/{checklist}/template', [ChecklistFileController::class, 'template'])->name('checklists.template');
        // Adjusting this procurement's own steps: add, remove, restore.
        Route::post('tahapan', [StepController::class, 'store'])->name('steps.store');
        Route::delete('tahapan/{checklist}', [StepController::class, 'destroy'])->name('steps.destroy');
        Route::post('tahapan/pulihkan/{exclusion}', [StepController::class, 'restore'])->name('steps.restore');
        Route::post('approval', [ApprovalController::class, 'store'])->name('approval.store');
        Route::put('approval', [ApprovalController::class, 'update'])->name('approval.update');
        Route::delete('approval', [ApprovalController::class, 'destroy'])->name('approval.destroy');
        Route::post('completion', [CompletionController::class, 'store'])->name('completion.store');
        // The executor submits the execution; TL Pengadaan's approval opens
        // Penyerahan.
        Route::post('execution-approval', [ExecutionApprovalController::class, 'store'])->name('execution-approval.store');
        Route::put('execution-approval', [ExecutionApprovalController::class, 'update'])->name('execution-approval.update');
        // Penyerahan: the executor submits, TL Pengadaan approves it on to
        // Pembayaran.
        Route::post('handover-approval', [HandoverApprovalController::class, 'store'])->name('handover-approval.store');
        Route::put('handover-approval', [HandoverApprovalController::class, 'update'])->name('handover-approval.update');
        // Pembayaran: Keuangan submits, TL Keuangan then the Asman approve;
        // the last approval records the payment and closes the job.
        Route::post('payment-approval', [PaymentApprovalController::class, 'store'])->name('payment-approval.store');
        Route::put('payment-approval', [PaymentApprovalController::class, 'update'])->name('payment-approval.update');
        // Contract amendments, on the Amandemen tab.
        Route::post('amandemen', [AmendmentController::class, 'store'])->name('amendments.store');
        Route::put('amandemen/{amendment}', [AmendmentController::class, 'update'])->name('amendments.update');
        Route::post('amandemen/{amendment}/berkas', [AmendmentController::class, 'upload'])->name('amendments.upload');
        Route::get('amandemen/{amendment}/berkas/{file}', [AmendmentController::class, 'file'])->name('amendments.file');
        Route::post('amandemen/{amendment}/ajukan', [AmendmentController::class, 'submit'])->name('amendments.submit');
        Route::post('amandemen/{amendment}/keputusan', [AmendmentController::class, 'decide'])->name('amendments.decide');
        Route::put('amandemen/{amendment}/penerbitan', [AmendmentController::class, 'saveIssue'])->name('amendments.issue-data');
        Route::put('amandemen/{amendment}/pic', [AmendmentController::class, 'assignPic'])->name('amendments.pic');
        Route::delete('amandemen/{amendment}', [AmendmentController::class, 'destroy'])->name('amendments.destroy');
        Route::post('amandemen/{amendment}/terbitkan', [AmendmentController::class, 'issue'])->name('amendments.issue');
        Route::put('amandemen/{amendment}/nodis-rendan', [AmendmentController::class, 'saveMemo'])->name('amendments.memo');
        Route::post('amandemen/{amendment}/teruskan', [AmendmentController::class, 'forward'])->name('amendments.forward');
        Route::post('amandemen/{amendment}/ajukan-terbit', [AmendmentController::class, 'submitIssue'])->name('amendments.submit-issue');
        Route::post('amandemen/{amendment}/kembalikan-penerbitan', [AmendmentController::class, 'returnIssue'])->name('amendments.return-issue');
        Route::put('amandemen/{amendment}/pic-rendan', [AmendmentController::class, 'assignRendanPic'])->name('amendments.rendan-pic');
        // Delivery Orders of a KHS contract, on the DO tab.
        Route::put('do/daftar-harga', [DeliveryOrderController::class, 'saveContractItems'])->name('delivery-orders.contract-items');
        Route::post('do', [DeliveryOrderController::class, 'store'])->name('delivery-orders.store');
        Route::put('do/{order}/permohonan', [DeliveryOrderController::class, 'saveRequest'])->name('delivery-orders.request');
        Route::post('do/{order}/nodis-usulan', [DeliveryOrderController::class, 'uploadRequest'])->name('delivery-orders.upload-request');
        Route::get('do/{order}/nodis-usulan', [DeliveryOrderController::class, 'requestFile'])->name('delivery-orders.request-file');
        Route::post('do/{order}/ajukan', [DeliveryOrderController::class, 'submit'])->name('delivery-orders.submit');
        Route::post('do/{order}/keputusan', [DeliveryOrderController::class, 'decide'])->name('delivery-orders.decide');
        Route::put('do/{order}/nodis-do', [DeliveryOrderController::class, 'saveMemo'])->name('delivery-orders.memo');
        Route::post('do/{order}/teruskan', [DeliveryOrderController::class, 'forward'])->name('delivery-orders.forward');
        Route::put('do/{order}/penerbitan', [DeliveryOrderController::class, 'saveIssue'])->name('delivery-orders.issue-data');
        Route::post('do/{order}/terbitkan', [DeliveryOrderController::class, 'issue'])->name('delivery-orders.issue');
        Route::post('do/{order}/lampiran-pendukung', [DeliveryOrderController::class, 'uploadSupporting'])->name('delivery-orders.upload-supporting');
        Route::get('do/{order}/lampiran-pendukung', [DeliveryOrderController::class, 'supportingFile'])->name('delivery-orders.supporting-file');
        Route::delete('do/{order}', [DeliveryOrderController::class, 'destroy'])->name('delivery-orders.destroy');
        Route::post('do/{order}/nodis-do/berkas', [DeliveryOrderController::class, 'uploadMemo'])->name('delivery-orders.upload-memo');
        Route::get('do/{order}/nodis-do/berkas', [DeliveryOrderController::class, 'memoFile'])->name('delivery-orders.memo-file');
        Route::post('do/{order}/ajukan-terbit', [DeliveryOrderController::class, 'submitIssue'])->name('delivery-orders.submit-issue');
        Route::post('do/{order}/kembalikan-penerbitan', [DeliveryOrderController::class, 'returnIssue'])->name('delivery-orders.return-issue');
        Route::put('do/{order}/pic', [DeliveryOrderController::class, 'assignPic'])->name('delivery-orders.pic');
        // Every file of the procurement at once, as a ZIP.
        Route::get('arsip-zip', DocumentArchiveDownloadController::class)->name('documents.archive');
        Route::post('documents', [DocumentController::class, 'store'])->name('documents.store');
        Route::post('documents/upload', [DocumentController::class, 'storeUpload'])->name('documents.upload');
        Route::get('documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
        Route::get('documents/{document}/edit', [DocumentController::class, 'edit'])->name('documents.edit');
        Route::put('documents/{document}', [DocumentController::class, 'update'])->name('documents.update');
        Route::post('documents/{document}/preview', [DocumentController::class, 'preview'])
            ->name('documents.preview');
        // The item table the Rincian Item being typed would print.
        Route::post('documents/{document}/rincian-item/preview', [DocumentController::class, 'itemsPreview'])
            ->middleware('throttle:60,1')
            ->name('documents.items-preview');
        Route::post('documents/{document}/pages', [DocumentController::class, 'pages'])
            ->name('documents.pages');
        Route::post('documents/{document}/regenerate', [DocumentController::class, 'regenerate'])
            ->name('documents.regenerate');
        Route::post('documents/{document}/signed', [DocumentController::class, 'storeSigned'])
            ->name('documents.signed.store');
        Route::delete('documents/{document}/signed', [DocumentController::class, 'destroyAllSigned'])
            ->name('documents.signed.destroy-all');
        Route::get('documents/{document}/signed/{upload}', [DocumentController::class, 'showSigned'])
            ->name('documents.signed.show');
        Route::delete('documents/{document}/signed/{upload}', [DocumentController::class, 'destroySigned'])
            ->name('documents.signed.destroy');
    });

    Route::get('penunjukan-pic', [PicAssignmentController::class, 'index'])->name('pic-assignments.index');

    // Work proposals: raised by a division, approved by the proposer's TL
    // and then the division's Direksi Pekerjaan (Asman).
    Route::prefix('usulan')->name('proposals.')->group(function () {
        Route::get('/', [ProposalController::class, 'index'])->middleware('can:menu.proposals')->name('index');
        Route::get('{procurement}', [ProposalController::class, 'show'])->name('show');
        Route::post('{procurement}/keputusan', [ProposalController::class, 'decide'])->name('decide');
        Route::post('{procurement}/ajukan-ulang', [ProposalController::class, 'resubmit'])->name('resubmit');
        Route::post('{procurement}/lampiran', [ProposalController::class, 'attach'])->name('attachments.store');
        Route::get('{procurement}/lampiran/{attachment}', [ProposalController::class, 'attachment'])->name('attachments.show');
        Route::delete('{procurement}/lampiran/{attachment}', [ProposalController::class, 'detach'])->name('attachments.destroy');
    });
    // Each menu is a right set on the "Hak Akses" screen.
    Route::get('planning', [PlanningController::class, 'index'])
        ->middleware('can:menu.planning')->name('planning.index');
    Route::get('execution', [ExecutionController::class, 'index'])
        ->middleware('can:menu.execution')->name('execution.index');
    Route::get('penyerahan', [FinanceController::class, 'handover'])
        ->middleware('can:menu.handover')->name('handover.index');
    Route::get('pembayaran', [FinanceController::class, 'index'])
        ->middleware('can:menu.finance')->name('finance.index');
    // The Keuangan menu became Pembayaran; old links still arrive.
    Route::redirect('keuangan', 'pembayaran');
    Route::get('approvals', [ApprovalQueueController::class, 'index'])
        ->middleware('can:open-approvals')->name('approvals.index');
    Route::get('monitoring', [MonitoringController::class, 'index'])
        ->middleware('can:menu.monitoring')->name('monitoring.index');
    // Amendments and Delivery Orders across every contract, on the same right.
    Route::get('monitoring/amandemen', [MonitoringController::class, 'amendments'])
        ->middleware('can:menu.monitoring')->name('monitoring.amendments');
    Route::get('monitoring/delivery-order', [MonitoringController::class, 'deliveryOrders'])
        ->middleware('can:menu.monitoring')->name('monitoring.delivery-orders');
    // The partners under contract now, a folder each.
    Route::get('monitoring/kontrak', [MonitoringController::class, 'contracts'])
        ->middleware('can:menu.monitoring')->name('monitoring.contracts');
    Route::get('documents', [DocumentArchiveController::class, 'index'])
        ->middleware('can:menu.documents')->name('documents.index');
    Route::get('documents/pekerjaan/{procurement}', [DocumentArchiveController::class, 'procurement'])
        ->middleware('can:menu.documents')->name('documents.procurement');

    // Perencanaan Anggaran: read on the menu right, kept by Anggaran.
    Route::get('perencanaan-anggaran', [BudgetPlanController::class, 'index'])
        ->middleware('can:menu.budget-plans')->name('budget-plans.index');
    Route::get('perencanaan-anggaran/excel', [BudgetPlanController::class, 'export'])
        ->middleware('can:menu.budget-plans')->name('budget-plans.export');
    Route::middleware('can:budget-plans.manage')->group(function () {
        Route::post('perencanaan-anggaran', [BudgetPlanController::class, 'store'])->name('budget-plans.store');
        // The monthly pagu the cash cards spend; before {budgetPlan}, which would catch it.
        Route::put('perencanaan-anggaran/pagu-bulanan', [MonthlyBudgetController::class, 'update'])->name('budget-plans.monthly-budget');
        Route::put('perencanaan-anggaran/{budgetPlan}', [BudgetPlanController::class, 'update'])->name('budget-plans.update');
        Route::delete('perencanaan-anggaran/{budgetPlan}', [BudgetPlanController::class, 'destroy'])->name('budget-plans.destroy');
    });

    // Request COA: Staf & TL propose/save/request activation; Keuangan edits & activates.
    Route::middleware('can:open-coa-requests')->group(function () {
        Route::get('request-coa', [CoaRequestController::class, 'index'])->name('coa-requests.index');
        Route::put('request-coa/{coaRequest}', [CoaRequestController::class, 'update'])->name('coa-requests.update');
    });
    Route::middleware('can:coa.request')->group(function () {
        Route::post('request-coa', [CoaRequestController::class, 'store'])->name('coa-requests.store');
        Route::post('request-coa/{coaRequest}/ajukan', [CoaRequestController::class, 'submit'])->name('coa-requests.submit');
        Route::post('request-coa/{coaRequest}/batalkan', [CoaRequestController::class, 'cancel'])->name('coa-requests.cancel');
        Route::delete('request-coa/{coaRequest}', [CoaRequestController::class, 'destroy'])->name('coa-requests.destroy');
    });
    Route::post('request-coa/{coaRequest}/aktivasi', [CoaRequestController::class, 'activate'])
        ->middleware('can:coa.manage')
        ->name('coa-requests.activate');

    Route::middleware('can:menu.reports')->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
    });

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::put('notifications', [NotificationController::class, 'update'])->name('notifications.update');
    // Polled by the open app (bell, Dashboard, browser pop-ups).
    Route::get('notifications/feed', [NotificationController::class, 'feed'])
        ->middleware('throttle:120,1')->name('notifications.feed');
    Route::put('notifications/{notification}/read', [NotificationController::class, 'read'])
        ->middleware('throttle:120,1')->name('notifications.read');
});
