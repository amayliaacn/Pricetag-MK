<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?></title>
    <link href="<?= base_url('assets/vendor/bootstrap/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/admin-theme.css') ?>" rel="stylesheet">
    <style>
        /* Tabel detail tidak boleh memaksa 13 kolom masuk ke layar sempit.
           Lebar minimum ditangani oleh .table-responsive sehingga pengguna
           dapat menggeser tabel secara horizontal. */
        #tabelProdukDetail { width: 100%; min-width: 1180px; table-layout: auto; }
        /* Seluruh isi tabel harus tetap terlihat. Teks panjang boleh turun
           baris, sehingga tidak diganti dengan tanda titik-titik. */
        #tabelProdukDetail th, #tabelProdukDetail td {
            white-space: normal !important;
            overflow: visible !important;
            text-overflow: clip !important;
            overflow-wrap: anywhere;
            word-break: normal;
            vertical-align: middle;
        }
        #tabelProdukDetail thead th {
            white-space: normal;
            overflow: visible;
            text-overflow: clip;
            overflow-wrap: anywhere;
            line-height: 1.2;
            vertical-align: top;
            text-align: left;
            padding-top: .75rem;
        }
        #tabelProdukDetail thead th.detail-checkbox-header {
            width: 3%;
            min-width: 42px;
            /* Match the direct checkbox placement in the product cells. */
            text-align: left;
            white-space: nowrap;
        }
        #tabelProdukDetail thead th.detail-checkbox-header input {
            margin-top: 0;
        }
        #tabelProdukDetail thead th.detail-header-nowrap {
            white-space: nowrap;
            overflow-wrap: normal;
        }
        #tabelProdukDetail thead th.detail-header-multiline {
            white-space: nowrap;
            overflow-wrap: normal;
        }
        #tabelProdukDetail .template-size { width: 100%; min-width: 92px; }
        #tabelProdukDetail .template-size-wrapper { position: relative; }
        #tabelProdukDetail .template-size-wrapper.is-required .template-size {
            border-color: #ff8a1f;
            color: #d96b00;
            background-color: #fffaf5;
            font-weight: 600;
            padding-left: 2rem;
        }
        #tabelProdukDetail .template-size-warning {
            position: absolute;
            z-index: 1;
            left: .65rem;
            top: 50%;
            transform: translateY(-50%);
            color: #f07800;
            pointer-events: none;
        }
        #templateToast { position: fixed; top: 24px; right: 24px; z-index: 1080; min-width: 260px; display: none; }
        #templateToast.print-discount-error { max-width: min(36rem, calc(100vw - 48px)); max-height: 65vh; overflow: auto; white-space: pre-wrap; overflow-wrap: anywhere; }
        /* Batasi tinggi modal dan scroll hanya pada daftar produk. Form harus
           menjadi flex container agar footer tetap terlihat di bawah modal. */
        #modalCetak .modal-content {
            max-height: calc(100vh - 2rem);
            display: flex;
            position: relative;
        }
        #modalCetak .print-loading-overlay, #printLoadingOverlayStandalone {
            position: fixed;
            z-index: 10;
            inset: 0;
            display: none;
            align-items: center;
            justify-content: center;
            background: rgba(0, 0, 0, .33);
        }
        #printLoadingOverlayStandalone { z-index: 1060; }
        #modalCetak .print-loading-box, #printLoadingOverlayStandalone .print-loading-box {
            width: 320px;
            max-width: 90%;
            padding: 27px 25px;
            border-radius: 9px;
            background: #fff;
            box-shadow: 0 8px 24px rgba(0, 0, 0, .18);
            text-align: center;
        }
        #modalCetak .print-loading-title, #printLoadingOverlayStandalone .print-loading-title { margin-bottom: 9px; font-size: 16px; font-weight: 600; }
        #modalCetak .print-loading-subtitle, #printLoadingOverlayStandalone .print-loading-subtitle { color: #777; font-size: 12px; }
        #modalCetak .print-loading-track, #printLoadingOverlayStandalone .print-loading-track {
            width: 100%;
            height: 5px;
            margin-top: 22px;
            overflow: hidden;
            border-radius: 6px;
            background: #FFEAD8;
        }
        #modalCetak .print-loading-progress, #printLoadingOverlayStandalone .print-loading-progress {
            position: relative;
            width: 0;
            height: 100%;
            border-radius: 6px;
            background: #FD7E14;
            transition: width .2s ease-out;
        }
        #printLoadingOverlayStandalone.is-printing .print-loading-progress::after {
            position: absolute;
            inset: 0;
            content: '';
            background: linear-gradient(105deg, transparent 0%, rgba(255,255,255,.28) 45%, rgba(255,255,255,.48) 50%, rgba(255,255,255,.28) 55%, transparent 100%);
            background-size: 220% 100%;
            animation: print-loading-shimmer 1.9s linear infinite;
        }
        @keyframes print-loading-shimmer {
            from { background-position: 150% 0; }
            to { background-position: -70% 0; }
        }
        @media (prefers-reduced-motion: reduce) {
            #modalCetak .print-loading-progress, #printLoadingOverlayStandalone .print-loading-progress { transition: none; }
            #modalCetak.is-printing .print-loading-progress::after { animation-duration: 4s; }
        }
        #modalCetak #formCetak {
            min-height: 0;
            display: flex;
            flex: 1 1 auto;
            flex-direction: column;
        }
        #modalCetak .modal-body {
            min-height: 0;
            flex: 1 1 auto;
            overflow-y: auto;
        }
        #modalCetak .modal-footer { flex-shrink: 0; background: #fff; }
        #modalCetak { --pop-orange:#E88719; --pop-green:#198754; --pop-border:#E5E7EB; }
        #modalPrintNotice .modal-content { border: 0; border-radius: 12px; overflow: hidden; }
        #modalPrintNotice .modal-header { display:block; text-align:center; border:0; padding:24px 24px 12px; }
        #modalPrintNotice .print-notice-close { position:absolute; top:14px; right:14px; z-index:1; }
        #modalPrintNotice .print-notice-icon { width:64px; height:64px; margin:0 auto 12px; border-radius:50%; display:grid; place-items:center; font-size:30px; }
        #modalPrintNotice .print-notice-icon.is-danger { color:#B42318; background:#FEE4E2; }
        #modalPrintNotice .print-notice-icon.is-warning { color:#B54708; background:#FEF0C7; }
        #modalPrintNotice .print-notice-icon.is-success { color:#027A48; background:#D1FADF; }
        #modalPrintNotice .print-notice-title { margin:0; font-size:19px; font-weight:600; }
        #modalPrintNotice .print-notice-description { margin:6px auto 0; max-width:520px; color:#667085; }
        #modalPrintNotice .modal-body { padding:12px 24px 20px; }
        #modalPrintNotice .print-notice-summary { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:16px; margin-bottom:12px; padding:14px 16px; border-radius:8px; background:#F5F6F8; }
        #modalPrintNotice .print-notice-summary > div { min-width:0; }
        #modalPrintNotice .print-notice-summary-label { display:block; color:#667085; font-size:12px; line-height:1.3; }
        #modalPrintNotice .print-notice-summary-value { display:block; margin-top:4px; color:#101828; font-size:20px; line-height:1.1; }
        #modalPrintNotice .print-notice-summary-value.is-valid { color:#027A48; }
        #modalPrintNotice .print-notice-summary-value.is-invalid { color:#B42318; }
        #modalPrintNotice .print-notice-summary-value.is-warning { color:#B54708; }
        /* Warning summary: the parent only lays out independent cards. */
        #modalPrintNotice.is-warning .print-notice-summary { grid-template-columns:repeat(2, minmax(0, 1fr)); gap:14px; padding:0; background:transparent; }
        #modalPrintNotice.is-warning .print-notice-summary-item { min-height:76px; padding:14px; border-radius:10px; background:#F5F6F8; }
        #modalPrintNotice.is-warning .print-notice-summary-item:nth-child(2) { background:#FEF0C7; }
        #modalPrintNotice.is-warning .print-notice-summary-item:nth-child(2) .print-notice-summary-label { color:#B54708; }
        #modalPrintNotice.is-warning .print-notice-summary-item:nth-child(2) .print-notice-summary-icon { background:transparent !important; border:0; box-shadow:none; color:#B54708; }
        #modalPrintNotice.is-rejection .print-notice-summary { grid-template-columns:repeat(3, minmax(0, 1fr)); gap:14px; padding:0; background:transparent; }
        #modalPrintNotice.is-rejection .print-notice-summary-item { min-height:76px; padding:14px; border-radius:10px; }
        #modalPrintNotice.is-rejection .print-notice-summary-item:nth-child(1) { background:#F5F6F8; }
        #modalPrintNotice.is-rejection .print-notice-summary-item:nth-child(2) { background:#D1FADF; }
        #modalPrintNotice.is-rejection .print-notice-summary-item:nth-child(3) { background:#FEE4E2; }
        #modalPrintNotice.is-rejection .print-notice-summary-item:nth-child(2) .print-notice-summary-icon,
        #modalPrintNotice.is-rejection .print-notice-summary-item:nth-child(3) .print-notice-summary-icon { background:transparent !important; border:0; box-shadow:none; }
        #modalPrintNotice.is-rejection .print-notice-summary-item:nth-child(2) .print-notice-summary-label,
        #modalPrintNotice.is-rejection .print-notice-summary-item:nth-child(2) .print-notice-summary-value { color:#027A48; }
        #modalPrintNotice.is-rejection .print-notice-summary-item:nth-child(3) .print-notice-summary-label,
        #modalPrintNotice.is-rejection .print-notice-summary-item:nth-child(3) .print-notice-summary-value { color:#B42318; }
        #modalPrintNotice .print-notice-summary-item { display:flex; align-items:center; gap:9px; }
        #modalPrintNotice .print-notice-summary-icon { width:30px; height:30px; flex:0 0 30px; display:grid; place-items:center; border-radius:8px; background:#EAECF0; color:#475467; }
        #modalPrintNotice .print-notice-summary-icon.is-valid { background:#D1FADF; color:#027A48; }
        #modalPrintNotice .print-notice-summary-icon.is-invalid { background:#FEE4E2; color:#B42318; }
        #modalPrintNotice .print-notice-summary-icon.is-warning { background:#FEF0C7; color:#B54708; }
        #modalPrintNotice .print-notice-list { max-height:300px; overflow:auto; }
        #modalPrintNotice .print-notice-card { padding:12px; border:1px solid #E4E7EC; border-radius:8px; }
        #modalPrintNotice .print-notice-card + .print-notice-card { margin-top:8px; }
        #modalPrintNotice.is-rejection .print-notice-card { padding:0 0 12px; border-color:#D1D5DB; }
        #modalPrintNotice.is-rejection .print-notice-card + .print-notice-card { margin-top:12px; }
        #modalPrintNotice.is-rejection .print-notice-card-header { padding:12px; background:#FFF1E8; border-radius:7px 7px 0 0; }
        #modalPrintNotice.is-rejection .print-notice-card > .print-notice-section-divider,
        #modalPrintNotice.is-rejection .print-notice-card > .print-notice-section-header,
        #modalPrintNotice.is-rejection .print-notice-card > .print-notice-section-info,
        #modalPrintNotice.is-rejection .print-notice-card > .print-notice-section-solution { margin-left:12px; margin-right:12px; }
        #modalPrintNotice.is-warning .print-notice-card { padding:0 0 12px; border-color:#D1D5DB; }
        #modalPrintNotice.is-warning .print-notice-card + .print-notice-card { margin-top:12px; }
        #modalPrintNotice.is-warning .print-notice-card-header { padding:12px; background:#FFF1E8; border-radius:7px 7px 0 0; }
        #modalPrintNotice.is-warning .print-notice-card > .print-notice-section-divider,
        #modalPrintNotice.is-warning .print-notice-card > .print-notice-section-header,
        #modalPrintNotice.is-warning .print-notice-card > .print-notice-section-info,
        #modalPrintNotice.is-warning .print-notice-card > .print-notice-section-solution { margin-left:12px; margin-right:12px; }
        #modalPrintNotice .print-notice-card-title { font-weight:600; }
        #modalPrintNotice .print-notice-card-meta { color:#667085; font-size:12px; }
        #modalPrintNotice .print-notice-card-detail { margin-top:7px; white-space:pre-wrap; }
        #modalPrintNotice .print-notice-card-header { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; }
        #modalPrintNotice .print-notice-card-heading { min-width:0; }
        #modalPrintNotice .print-notice-badge { display:inline-flex; align-items:center; gap:5px; flex:0 0 auto; max-width:48%; padding:4px 8px; border-radius:999px; background:#FEE4E2; color:#B42318; font-size:11px; font-weight:600; line-height:1.2; }
        #modalPrintNotice .print-notice-badge.is-warning { background:#FEF0C7; color:#B54708; }
        #modalPrintNotice.is-rejection .print-notice-badge.is-warning { color:#A16207; }
        #modalPrintNotice .print-notice-info-line { display:flex; align-items:center; gap:7px; margin-top:9px; }
        #modalPrintNotice .print-notice-info-line i { flex:0 0 16px; color:#667085; }
        #modalPrintNotice .print-notice-solution { margin-top:11px; padding-top:10px; border-top:1px solid #EAECF0; }
        #modalPrintNotice.is-technical .print-notice-solution { margin-top:0; padding-top:0; border-top:0; }
        #modalPrintNotice.is-technical .print-notice-solution > .print-notice-card-detail { margin-top:0; }
        #modalPrintNotice.is-connection .print-notice-solution { margin-top:0; padding-top:0; border-top:0; }
        #modalPrintNotice.is-connection .print-notice-solution > .print-notice-card-detail { margin-top:0; }
        #modalPrintNotice.is-connection .print-notice-card { padding:12px; }
        #modalPrintNotice .print-notice-solution i { color:#B54708; }
        #modalPrintNotice .print-notice-section-divider { margin:14px 0; border-top:1px solid #EAECF0; }
        #modalPrintNotice .print-notice-section-header { display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; margin-top:8px; }
        #modalPrintNotice .print-notice-section-badges { display:flex; flex:1 1 auto; min-width:0; flex-wrap:wrap; justify-content:flex-end; gap:5px; max-width:100%; margin-left:auto; }
        #modalPrintNotice.is-rejection .print-notice-section-badges .print-notice-badge,
        #modalPrintNotice.is-warning .print-notice-section-badges .print-notice-badge { flex:0 0 auto; min-width:max-content; max-width:100%; white-space:nowrap; overflow-wrap:normal; }
        #modalPrintNotice .print-notice-section-title { color:#B42318; font-size:14px; font-weight:600; }
        #modalPrintNotice .print-notice-section-header.is-warning .print-notice-section-title { color:#A16207; }
        #modalPrintNotice .print-notice-section-info { display:flex; align-items:center; gap:7px; margin-top:7px; color:#475467; font-size:13px; }
        #modalPrintNotice .print-notice-section-info > i { flex:0 0 16px; width:16px; color:#667085; }
        #modalPrintNotice .print-notice-section-value { margin-top:0; }
        #modalPrintNotice .print-notice-section-value + .print-notice-section-value { margin-top:4px; }
        #modalPrintNotice .print-notice-section-value .text-warning { color:#A16207 !important; }
        #modalPrintNotice .print-notice-section-detail { margin-top:6px; color:#475467; white-space:pre-wrap; }
        #modalPrintNotice .print-notice-section-info + .print-notice-solution { margin-top:7px; }
        #modalPrintNotice .print-notice-section-solution { margin-top:7px; padding-top:0; border-top:0; align-items:flex-start; font-size:13px; }
        #modalPrintNotice .print-notice-section-solution { align-items:center; }
        #modalPrintNotice .print-notice-section-solution i { flex:0 0 16px; width:16px; }
        #modalPrintNotice.is-rejection .print-notice-section-solution.is-danger { align-items:center; }
        #modalPrintNotice.is-rejection .print-notice-section-solution > i { display:flex; align-items:center; justify-content:center; line-height:1; }
        #modalPrintNotice.is-rejection .print-notice-section-solution.is-single-line > i { transform:translateY(4px); }
        #modalPrintNotice.is-warning .print-notice-section-solution > i { display:flex; align-items:center; justify-content:center; line-height:1; }
        #modalPrintNotice .modal-footer { display:flex; justify-content:flex-end; gap:8px; border-top:1px solid #EAECF0; }
        #printSuccessToast { position:fixed; top:24px; right:24px; z-index:1080; display:none; min-width:260px; padding:12px 16px !important; border:1px solid #A6D9B8; border-radius:8px; background:#ECFDF3; color:#166534; font-weight:500; }
        #printSuccessToast i { flex:0 0 auto; color:#15803D; font-size:1rem; line-height:1; }
        #printSuccessToast { align-items:center; gap:12px; }
        @media (max-width:576px) { #modalPrintNotice .modal-dialog { margin:10px; } #modalPrintNotice .modal-header, #modalPrintNotice .modal-body { padding-left:16px; padding-right:16px; } #modalPrintNotice .print-notice-summary { grid-template-columns:1fr; gap:10px; } }
        #modalCetak .modal-header { border-bottom:1px solid var(--pop-border); padding:16px 18px; }
        #modalCetak .modal-title { color:#171717; font-size:18px; font-weight:600; }
        #modalCetak .modal-title i { color:var(--pop-orange); font-size:22px; margin-right:8px; }
        #modalCetak .modal-body { padding:16px 18px; }
        #modalCetak .pop-section { background:#fff; border:1px solid var(--pop-border); border-radius:9px; padding:16px; }
        #modalCetak .pop-section-title, #modalCetak .pop-preview-title { color:#171717; font-weight:600; }
        #modalCetak .pop-section-title { font-size:16px; }
        #modalCetak .pop-section-desc { color:#6B7280; font-size:13px; margin:4px 0 10px; }
        #modalCetak .vegetable-pair-candidate { min-height:60px; display:flex; align-items:center; gap:10px; }
        #modalCetak .vegetable-pair-candidate + .vegetable-pair-candidate { margin-top:2px; }
        #modalCetak .vegetable-pair-candidate input { appearance:none; width:21px; height:21px; flex:0 0 21px; border:1px solid #CBD0D5; border-radius:50%; background:#fff; position:relative; }
        #modalCetak .vegetable-pair-candidate input:checked { background:var(--pop-green); border-color:var(--pop-green); }
        #modalCetak .vegetable-pair-candidate input:checked::after { content:'✓'; color:#fff; position:absolute; inset:0; display:grid; place-items:center; font-size:14px; font-weight:700; }
        #modalCetak .vegetable-pair-candidate input:disabled { background:#F3F4F6; border-color:#BFC5CC; cursor:not-allowed; }
        #modalCetak .vegetable-pair-candidate.is-paired .vegetable-candidate-text { color:#6B7280; }
        #modalCetak .vegetable-pair-candidate.is-paired:hover input:disabled { border-color:#DC3545; box-shadow:0 0 0 2px rgba(220,53,69,.16); }
        #modalCetak .vegetable-pair-candidate.is-paired:hover { cursor:not-allowed; }
        #modalCetak .vegetable-candidate-text { color:#171717; font-size:14px; font-weight:600; line-height:1.25; flex:1; }
        #modalCetak .vegetable-candidate-plu { display:block; color:#6B7280; font-size:13px; font-weight:400; margin-top:4px; }
        #modalCetak .vegetable-candidate-status { display:inline-flex; align-items:center; justify-content:center; width:82px; padding:5px 8px; border-radius:5px; background:#F0F1F3; color:#6B7280; font-size:11px; font-weight:600; line-height:1.2; white-space:nowrap; }
        #modalCetak .vegetable-candidate-status.is-paired { background:#E8F5ED; color:var(--pop-green); }
        #modalCetak #btnGabungkanVegetable { width:100%; height:44px; border:0; border-radius:999px; background:#E9ECEF; color:#9299A1; font-weight:600; margin-top:10px; }
        #modalCetak #btnGabungkanVegetable:not(:disabled) { background:var(--pop-green); color:#fff; cursor:pointer; }
        #modalCetak #btnGabungkanVegetable:not(:disabled):hover { background:#157347; }
        #modalCetak .pop-preview-title { font-size:15px; margin:20px 0 12px; }
        #modalCetak .pop-preview-table { margin-bottom:0; }
        #modalCetak .pop-preview-table thead th { background:#F5F6F8; color:#212529; font-weight:600; border-bottom:1px solid var(--pop-border); }
        #modalCetak .pop-preview-table td { color:#212529; border-bottom:1px solid var(--pop-border); padding:12px 10px; vertical-align:middle; }
        #modalCetak .pair-product-group { border-left:3px solid var(--pop-green); padding-left:8px; }
        #modalCetak .pair-product-group > div + div { margin-top:5px; }
        #modalCetak .pair-template-group { display:inline-flex; align-items:center; gap:8px; }
        #modalCetak .pair-marker { display:inline-flex; align-items:center; gap:4px; padding:5px 8px; margin-top:0; border-radius:5px; background:#E8F5ED; color:var(--pop-green); font-size:11px; font-weight:600; }
        #modalCetak .split-pair { display:inline-flex; align-items:center; gap:6px; min-height:32px; margin-top:10px; padding:7px 13px; border:1px solid #DC3545; border-radius:6px; background:#FFF0F1; color:#C82333; font-size:12px; font-weight:600; }
        #modalCetak .split-pair:hover { background:#DC3545; color:#fff; }
        #modalCetak .qty-stepper { display:inline-flex; align-items:center; justify-content:center; gap:5px; }
        #modalCetak .qty-stepper button { width:30px; height:30px; padding:0; border:0; border-radius:50%; display:grid; place-items:center; background:#FFF0DF; color:var(--pop-orange); }
        #modalCetak .qty-stepper button:hover:not(:disabled) { background:#FFE0B9; }
        #modalCetak .qty-stepper button:disabled { background:#F3F4F6; color:#B5B5B5; cursor:not-allowed; }
        #modalCetak .qty-stepper input { width:43px; height:30px; padding:0; border:1px solid transparent; border-radius:5px; background:transparent; color:#212529; font-size:14px; font-weight:600; text-align:center; font-variant-numeric:tabular-nums; }
        #modalCetak .qty-stepper input:focus { border-color:var(--pop-orange); outline:0; }
        #modalCetak .qty-stepper input::-webkit-outer-spin-button, #modalCetak .qty-stepper input::-webkit-inner-spin-button { -webkit-appearance:none; margin:0; }
        #modalCetak .qty-stepper input[type=number] { -moz-appearance:textfield; }
        #modalCetak .remove-print-product { display:inline-flex; align-items:center; justify-content:center; width:36px; height:36px; margin-left:4px; padding:0; border:0; background:transparent; color:#DC3545; cursor:pointer; }
        #modalCetak .remove-print-product i { font-size:15px; line-height:1; }
        #modalCetak .remove-print-product:hover { color:#B02A37; }
        #modalCetak .pop-summary { display:flex; justify-content:space-between; align-items:center; gap:16px; margin-top:16px; padding:14px; border-radius:6px; background:#F5F6F8; color:#212529; font-size:13px; }
        #modalCetak .pop-summary-lines { display:flex; flex-direction:column; gap:8px; }
        #modalCetak .pop-summary-total { font-size:14px; font-weight:600; white-space:nowrap; }
        @media (max-width:576px) { #modalCetak .modal-body { padding:12px; } #modalCetak .pop-preview-table { min-width:620px; } #modalCetak .pop-summary { align-items:flex-start; } }
        .search-print-card .card-body { padding: 12px 16px; }
        .search-print-card .control-label { display: block; font-size: .875rem; font-weight: 700; color: #202124; margin-bottom: 4px; }
        .manual-detail-page > main.detail-page-main { width: 100%; max-width: 1440px; padding-left: 20px !important; padding-right: 20px !important; }
        .manual-detail-page > main.detail-page-main > .detail-content-container { width: 100%; max-width: none; padding-left: 0; padding-right: 0; }
        .search-print-card .search-group { flex: 1 1 480px; min-width: min(300px, 100%); }
        .search-print-card .size-group { flex: 0 1 190px; min-width: 160px; }
        .search-print-card .search-control { position: relative; }
        .search-print-card .search-control i { position: absolute; left: 10px; top: 10px; color: #6c757d; }
        .search-print-card .search-control input { padding-left: 32px; }
        .search-print-card .control-divider { height: 48px; border-left: 1px solid #dee2e6; }
        .detail-table-card { width: 100%; overflow: visible; }
        .detail-table-card .table-responsive {
            width: 100%;
            overflow-x: auto;
            overflow-y: hidden;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: auto;
        }
        .detail-table-card .table-responsive::-webkit-scrollbar { height: 12px; }
        .detail-table-card .table-responsive::-webkit-scrollbar-thumb {
            background: #adb5bd;
            border-radius: 999px;
        }
        .detail-table-card .table-responsive::-webkit-scrollbar-track { background: #f1f3f5; }
        .detail-table-header { align-items: center; }
        .detail-table-title { min-width: 0; }
        .detail-table-title h4 { white-space: nowrap; }
        .detail-table-title p { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .bulk-template-control { min-width: 0; flex: 0 0 auto; flex-wrap: nowrap !important; }
        .bulk-template-control .bulk-template-count { white-space: nowrap; background: #fff0e6; border: 0; border-radius: 999px; color: #f06416; font-size: .75rem; font-weight: 600; line-height: 1.25; padding: .38rem .72rem; }
        .bulk-template-divider { width: 1px; height: 34px; margin: 0 2px; background: #e5e7eb; }
        .bulk-template-group { display: flex; align-items: center; gap: 10px; padding: 7px 9px; background: #fff7f1; border-radius: 11px; }
        .bulk-template-control .bulk-template-label { color: #111827; font-size: .875rem; font-weight: 700; white-space: nowrap; }
        .bulk-template-control .bulk-template-label i { color: #ff6900; font-size: 1.6rem; line-height: 1; vertical-align: middle; }
        .bulk-template-control .bulk-template-select { width: 108px; min-width: 105px; max-width: 110px; height: 35px; padding: .25rem 1.85rem .25rem .65rem; background-color: #fff; border: 1px solid #e1e5eb; border-radius: 8px; box-shadow: 0 1px 2px rgba(17, 24, 39, .05); }
        .bulk-template-control .btn-apply-template { height: 35px; padding: .25rem .8rem; background-color: #ff6900; border-color: #ff6900; border-radius: 8px; color: #fff; font-weight: 600; }
        .bulk-template-control .btn-apply-template:disabled { background-color: #fdba8c; border-color: #fdba8c; color: #fff; opacity: 1; cursor: not-allowed; }
        .bulk-template-control .btn-apply-template:hover,
        .bulk-template-control .btn-apply-template:focus { background-color: #d96500; border-color: #d96500; color: #fff; }
        #btnCetak:disabled { background-color: rgba(220, 53, 69, .55); border-color: rgba(220, 53, 69, .55); color: #fff; opacity: 1; cursor: not-allowed; }
        @media (min-width: 992px) {
            .manual-detail-page > main.detail-page-main > .d-flex:nth-child(2) { align-items: center !important; }
            .manual-detail-page .mk-template-banner { padding-left: 18px; padding-right: 18px; }
            .manual-detail-page .detail-table-card { width: 100%; }
        }
        @media (max-width: 991.98px) {
            .detail-table-card .px-3.pt-3 { flex-wrap: wrap; align-items: flex-start; }
            .detail-table-card .px-3.pt-3 > div { min-width: 0; }
            .detail-table-title { flex: 1 1 100%; }
            .detail-table-title h4,
            .detail-table-title p { white-space: normal; }
            .bulk-template-control { flex: 1 1 100%; justify-content: flex-end !important; flex-wrap: wrap !important; }
            .bulk-template-divider { display: none; }
            .bulk-template-group { flex-wrap: wrap; }
        }
        @media (max-width: 767.98px) {
            .manual-detail-page > main.detail-page-main { padding-left: 12px !important; padding-right: 12px !important; }
            .search-print-card .card-body { gap: 10px !important; }
            .search-print-card .search-group,
            .search-print-card .size-group { flex-basis: 100%; min-width: 100%; }
            .search-print-card #btnCetak { width: 100%; }
        }
    </style>
</head>
<?php $isManualDetail = ! empty($history) && (int) ($history['source_type'] ?? 0) === 1; $detailLabel = $isManualDetail ? 'Detail Input' : 'Detail Import'; $infoLabel = $isManualDetail ? 'Informasi Input' : 'Informasi Import'; $historyLabel = $isManualDetail ? 'History Input' : 'History Import'; ?>
<body class="mk-body <?= $isManualDetail ? 'manual-detail-page' : '' ?>">
    <nav class="navbar navbar-expand-lg mk-topbar">
        <div class="container">
            <a class="navbar-brand" href="<?= base_url('dashboard') ?>"><img src="<?= base_url('assets/img/logo.png') ?>" alt="Manna Kampus" class="mk-logo-sm"></a>
            <div class="dropdown">
                <button class="btn mk-user-pill dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-person"></i> <span>Halo, <strong><?= esc(session()->get('username')) ?></strong> <span class="text-muted">(<?= esc(session()->get('role')) ?>)</span></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li><a class="dropdown-item" href="<?= base_url('profile/password') ?>"><i class="bi bi-key me-2 text-warning"></i>Ubah Password</a></li>
                    <li><a class="dropdown-item text-danger" href="<?= base_url('logout') ?>"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>
    <main class="container py-4 detail-page-main">
    <div class="d-flex justify-content-between align-items-start mb-0"><nav aria-label="breadcrumb"><ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>" class="text-decoration-none"><i class="bi bi-house-door text-warning"></i></a></li>
        <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>" class="text-decoration-none">Dashboard</a></li>
        <?php if (! empty($history)): ?><li class="breadcrumb-item"><a href="<?= base_url('import-history?mode=' . ($isManualDetail ? 'manual' : 'excel')) ?>" class="text-decoration-none text-warning fw-semibold"><?= $historyLabel ?></a></li><?php endif; ?>
        <li class="breadcrumb-item active" aria-current="page"><?= $detailLabel ?></li>
    </ol></nav><?php if (session()->get('outlet_name') || session()->get('outlet_code')): ?><div class="mk-dashboard-outlet"><i class="bi bi-shop"></i><div><small>OUTLET AKTIF</small><strong><?= esc(session()->get('outlet_code') ?: session()->get('outlet_name')) ?></strong></div></div><?php endif; ?></div>
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-0 mb-2" style="<?= session()->get('role') === 'user' ? 'margin-top:-25px;' : '' ?>">
        <div><h2 class="mk-title mb-1"><?= ! empty($history) ? $detailLabel : 'Daftar Data Price Tag' ?></h2>
            <p class="mk-subtitle mb-0"><?= ! empty($history) ? ($isManualDetail ? 'Detail data produk yang telah diinput secara manual.' : 'Detail data produk dari file yang telah diimport.') : 'Kelola, cari, dan cetak price tag produk.' ?></p>
        </div>
        <div class="d-flex gap-2">
        <?php if (! empty($history)): ?><a href="<?= base_url('import-history?mode=' . ($isManualDetail ? 'manual' : 'excel')) ?>" class="btn mk-btn-primary btn-sm"><?= $isManualDetail ? 'History Input Manual' : 'History Import' ?></a><?php endif; ?>
            <a href="<?= base_url('dashboard') ?>" class="btn btn-primary btn-sm mk-icon-link" style="min-width:190px; justify-content:center;"><i class="bi bi-speedometer2"></i><span>Kembali ke Dashboard</span></a>
        </div>
    </div>
    <?php if (! empty($history)): ?>
        <section class="mk-template-banner mb-3 py-3">
            <div class="mk-template-icon"><i class="bi bi-file-earmark-text"></i></div>
            <?php $detailImportedAt = new DateTimeImmutable($history['imported_at'], new DateTimeZone('UTC')); $detailImportedAt = $detailImportedAt->setTimezone(new DateTimeZone('Asia/Jakarta')); ?>
            <div class="mk-template-copy"><h5><?= $infoLabel ?></h5><p class="mb-0"><i class="bi bi-file-earmark me-2"></i><?= esc($history['file_name']) ?> <span class="mx-2">|</span> <i class="bi bi-shop me-1"></i><?= esc($history['outlet_code'] . ' - ' . $history['outlet_name']) ?> <span class="mx-2">|</span> <i class="bi bi-calendar3 me-1"></i><?= esc($detailImportedAt->format('d M Y')) ?> <span class="mx-2">|</span> <i class="bi bi-clock me-1"></i><?= esc($detailImportedAt->format('H:i:s')) ?> <span class="mx-2">|</span> <i class="bi bi-person me-1"></i><?= esc($history['username'] ?? '-') ?></p></div>
        </section>
    <?php endif; ?>
    <div class="detail-content-container mt-4">
    <div class="card shadow-sm mb-4 search-print-card">
    <div class="card-body d-flex flex-wrap gap-3 align-items-end">
        <div class="search-group">
            <label for="searchProduk" class="control-label">Cari Produk</label>
            <div class="search-control"><i class="bi bi-search"></i><input type="search" id="searchProduk" class="form-control" placeholder="Cari berdasarkan PLU, nama barang, atau varian..." autocomplete="off"></div>
        </div>
        <div class="control-divider d-none d-lg-block"></div>
        <div class="size-group">
            <label for="filterUkuran" class="control-label">Filter Template POP</label>
            <select id="filterUkuran" class="form-select"><option value="all" <?= ($templateFilter ?? 'all') === 'all' ? 'selected' : '' ?>>Semua Ukuran</option><option value="kcl" <?= ($templateFilter ?? '') === 'kcl' ? 'selected' : '' ?>>Kecil</option><option value="tgg" <?= ($templateFilter ?? '') === 'tgg' ? 'selected' : '' ?>>Tanggung</option><option value="mpdf" <?= ($templateFilter ?? '') === 'mpdf' ? 'selected' : '' ?>>A4</option><option value="pricetag" <?= ($templateFilter ?? '') === 'pricetag' ? 'selected' : '' ?>>Price Tag</option><option value="a5" <?= ($templateFilter ?? '') === 'a5' ? 'selected' : '' ?>>A5</option><option value="segitiga" <?= ($templateFilter ?? '') === 'segitiga' ? 'selected' : '' ?>>Segitiga</option><option value="segitiga_kecil" <?= ($templateFilter ?? '') === 'segitiga_kecil' ? 'selected' : '' ?>>Segitiga Kecil</option><option value="fresh" <?= ($templateFilter ?? '') === 'fresh' ? 'selected' : '' ?>>Butcher</option><option value="curah" <?= ($templateFilter ?? '') === 'curah' ? 'selected' : '' ?>>Vegetable</option><option value="vegetable_tgg" <?= ($templateFilter ?? '') === 'vegetable_tgg' ? 'selected' : '' ?>>Vegetable Tanggung</option></select>
        </div>

        <button type="button" id="btnCetak" class="btn btn-danger" disabled>
            <i class="bi bi-printer me-1"></i>Cetak Terpilih (<span id="jumlahTerpilih">0</span>)
        </button>
    </div>
    </div>
    <div class="mt-4">
        <?php
            $formatPeriod = static function ($value): string {
                if (empty($value)) return '-';

                $date = \DateTime::createFromFormat('!Y-m-d', (string) $value);
                if ($date === false) return '-';

                $months = [
                    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
                    5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
                    9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
                ];

                return $date->format('d') . ' ' . $months[(int) $date->format('n')] . ' ' . $date->format('Y');
            };
        ?>
        <div class="d-flex justify-content-between align-items-center mb-4" style="display:none !important;">
            <div>
                <h3><?= ! empty($history) ? 'Snapshot Import' : 'Daftar Data Price Tag' ?></h3>
                <?php if (! empty($history)): ?><div class="text-muted small"><?= esc($history['file_name']) ?> · <?= esc($history['outlet_code'] . ' - ' . $history['outlet_name']) ?> · <?= esc($history['imported_at']) ?></div><?php endif; ?>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= base_url('import-history') ?>" class="btn mk-btn-primary btn-sm">History Import</a>
                <a href="<?= base_url('dashboard') ?>" class="btn btn-secondary btn-sm">Kembali ke Dashboard</a>
            </div>
        </div>

        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= session()->getFlashdata('success') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= nl2br(esc(session()->getFlashdata('error'))) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div id="product-table-header" class="card shadow-sm detail-table-card">
            <div class="card-body p-0">
                <div class="px-3 pt-3 d-flex justify-content-between gap-3 detail-table-header"><div class="detail-table-title"><h4 class="mb-1"><i class="bi bi-database text-warning me-2"></i>Data Produk</h4><p class="text-muted mb-0"><?= $isManualDetail ? 'Daftar produk yang diinput manual dari file ' . esc($history['file_name']) . '.' : 'Daftar produk yang diimport dari file Excel.' ?></p></div><div class="d-flex align-items-center justify-content-end gap-2 bulk-template-control"><span id="bulkTemplateCount" class="badge bulk-template-count">0 produk dipilih</span><span class="bulk-template-divider" aria-hidden="true"></span><div class="bulk-template-group"><span class="bulk-template-label"><i class="bi bi-layers-fill me-1"></i>Atur Template</span><select id="bulkTemplateSize" class="form-select form-select-sm bulk-template-select" aria-label="Ukuran template untuk produk terpilih"><option value="">Pilih ukuran</option><option value="kcl">Kecil</option><option value="tgg">Tanggung</option><option value="mpdf">A4</option><option value="pricetag">Price Tag</option><option value="a5">A5</option><option value="segitiga">Segitiga</option><option value="segitiga_kecil">Segitiga Kecil</option><option value="fresh">Butcher</option><option value="curah">Vegetable</option><option value="vegetable_tgg">Vegetable Tanggung</option></select><button type="button" id="btnApplyTemplate" class="btn btn-apply-template btn-sm text-nowrap" disabled><i class="bi bi-check-lg me-1"></i>Terapkan</button></div><?php if ($isManualDetail): ?><a class="btn btn-primary btn-sm text-nowrap" href="<?= base_url('import-history/manual/' . (int) $history['id']) ?>"><i class="bi bi-plus-lg me-1"></i>Tambah Produk</a><?php else: ?><button type="button" class="btn btn-primary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="bi bi-plus-lg me-1"></i>Tambah Produk</button><?php endif; ?></div></div>
                <div class="table-responsive">
                <table id="tabelProdukDetail" class="table table-striped table-hover m-0 align-middle">
                    <colgroup>
                        <col style="width:3%"><col style="width:4%"><col style="width:7%"><col style="width:7%"><col style="width:7%"><col style="width:13%"><col style="width:12%"><col style="width:9%"><col style="width:10%"><col style="width:6%"><col style="width:8%"><col style="width:9%"><col style="width:4%">
                    </colgroup>
                    <thead class="table-dark">
                        <tr>
                            <th class="detail-checkbox-header">
                                <input type="checkbox" id="checkAll" class="form-check-input mt-0" title="Pilih semua produk" aria-label="Pilih semua produk">
                            </th>
                            <th class="detail-header-nowrap">No</th>
                            <th class="detail-header-multiline">Awal<br>Periode</th>
                            <th class="detail-header-multiline">Akhir<br>Periode</th>
                            <th class="detail-header-nowrap">SKU/PLU</th>
                            <th class="detail-header-nowrap">Nama Produk</th>
                            <th class="detail-header-nowrap">Varian</th>
                            <th class="detail-header-nowrap">Harga Normal</th>
                            <th class="detail-header-multiline">Program Promo<br>(Rp / %)</th>
                            <th class="detail-header-multiline">Alokasi<br>(Pcs)</th>
                            <th class="detail-header-nowrap">Status Cetak</th>
                            <th class="detail-header-multiline">Ukuran<br>Template *</th>
                            <th class="detail-header-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tags)): ?>
                            <tr id="emptySourceState"><td colspan="13" class="text-center py-3">Belum ada data produk</td></tr>
                        <?php else: ?>
                            <?php foreach ($tags as $tagIndex => $tag): ?>
                                <?php
                                    $tagId = (int) ($tag['id'] ?? 0);
                                    $isPrinted = (int) ($tag['is_printed'] ?? 0) === 1;
                $templateSize = in_array(($tag['template_size'] ?? ''), ['tgg', 'kcl', 'mpdf', 'pricetag', 'a5', 'fresh', 'curah', 'segitiga', 'segitiga_kecil', 'vegetable_tgg'], true) ? $tag['template_size'] : '';
                                ?>
                                <tr>
                                    <td>
                                        <input
                                            type="checkbox"
                                            class="form-check-input product-check"
                                            data-id="<?= $tagId ?>"
                                            data-sku="<?= esc($tag['sku_plu']) ?>"
                                            data-name="<?= esc($tag['name']) ?>"
                                            data-variant="<?= esc($tag['variant'] ?? '') ?>"
                                            data-size="<?= esc($templateSize) ?>"
                                            data-start-period="<?= esc($tag['start_period'] ?? '') ?>"
                                            data-end-period="<?= esc($tag['end_period'] ?? '') ?>"
                                            data-allocation="<?= (int) ($tag['allocation_pcs'] ?? 0) ?>"
                                            data-discount="<?= (float) ($tag['discount_percent'] ?? 0) ?>"
                                            data-promo="<?= esc($tag['promo_price'] ?? '') ?>"
                                        >
                                    </td>
                                    <td><?= $tagIndex + 1 ?></td>
                                    <td><?= esc($formatPeriod($tag['start_period'] ?? null)) ?></td>
                                    <td><?= esc($formatPeriod($tag['end_period'] ?? null)) ?></td>
                                    <td><?= str_starts_with((string) ($tag['sku_plu'] ?? ''), 'AUTO-') ? '<span class="text-muted">Tanpa PLU</span>' : esc($tag['sku_plu']) ?></td>
                                    <td class="product-name-cell"><?= esc($tag['name']) ?></td>
                                    <td><?= esc($tag['variant']) ?: '-' ?></td>
                                    <td>Rp <?= number_format($tag['normal_price'], 0, ',', '.') ?></td>
                                    <td><?= !empty($tag['discount_percent']) ? number_format($tag['discount_percent'], 0, ',', '.') . '%' : (!empty($tag['promo_price']) ? 'Rp ' . number_format($tag['promo_price'], 0, ',', '.') : (!empty($tag['promo_text']) ? esc($tag['promo_text']) : '-')) ?></td>
                                    <td>
                                        <?= !empty($tag['allocation_pcs']) ? number_format($tag['allocation_pcs'], 0, ',', '.') : '-' ?>
                                    </td>
                                    <td>
                                        <form method="post" action="<?= base_url('pricetag/printed/' . $tagId) ?>" class="d-inline printed-form">
                                            <input type="hidden" name="is_printed" value="0">
                                            <label class="form-check d-flex align-items-center gap-1 mb-0">
                                                <input
                                                    type="checkbox"
                                                    name="is_printed"
                                                    value="1"
                                                    class="form-check-input printed-check"
                                                    <?= $isPrinted ? 'checked' : '' ?>
                                                    <?= $tagId === 0 ? 'disabled' : '' ?>
                                                >
                                                <span class="badge <?= $isPrinted ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $isPrinted ? 'Sudah' : 'Belum' ?></span>
                                            </label>
                                        </form>
                                    </td>
                                    <td><form method="post" class="template-size-form" action="<?= base_url('pricetag/template/' . $tagId) ?><?= !empty($history['id']) ? '?import_id=' . (int) $history['id'] : '' ?>"><div class="template-size-wrapper <?= $templateSize === '' ? 'is-required' : '' ?>"><i class="bi bi-exclamation-triangle-fill template-size-warning <?= $templateSize === '' ? '' : 'd-none' ?>" aria-hidden="true"></i><select name="template_size" class="form-select form-select-sm template-size" <?= $tagId === 0 ? 'disabled' : '' ?>><option value="" <?= $templateSize === '' ? 'selected' : '' ?>>Pilih ukuran</option><option value="kcl" <?= $templateSize === 'kcl' ? 'selected' : '' ?>>Kecil</option><option value="tgg" <?= $templateSize === 'tgg' ? 'selected' : '' ?>>Tanggung</option><option value="mpdf" <?= $templateSize === 'mpdf' ? 'selected' : '' ?>>A4</option><option value="pricetag" <?= $templateSize === 'pricetag' ? 'selected' : '' ?>>Price Tag</option><option value="a5" <?= $templateSize === 'a5' ? 'selected' : '' ?>>A5</option><option value="segitiga" <?= $templateSize === 'segitiga' ? 'selected' : '' ?>>Segitiga</option><option value="segitiga_kecil" <?= $templateSize === 'segitiga_kecil' ? 'selected' : '' ?>>Segitiga Kecil</option><option value="fresh" <?= $templateSize === 'fresh' ? 'selected' : '' ?>>Butcher</option><option value="curah" <?= $templateSize === 'curah' ? 'selected' : '' ?>>Vegetable</option><option value="vegetable_tgg" <?= $templateSize === 'vegetable_tgg' ? 'selected' : '' ?>>Vegetable Tanggung</option></select></div></form></td>
                                    <td class="text-center" style="min-width:76px;">
                                        <button type="button" class="btn btn-primary mk-icon-btn btn-edit"
                                            data-id="<?= $tagId ?>"
                                            data-sku="<?= esc($tag['sku_plu']) ?>"
                                            data-name="<?= esc($tag['name']) ?>"
                                            data-variant="<?= esc($tag['variant'] ?? '') ?>"
                                            data-price="<?= (int) $tag['normal_price'] ?>"
                                            data-discount="<?= esc($tag['discount_percent'] ?? '') ?>"
                                            data-promo="<?= esc($tag['promo_price'] ?? '') ?>"
                                            data-template="<?= esc($templateSize) ?>"
                                            data-allocation="<?= esc($tag['allocation_pcs'] ?? '') ?>"
                                            data-start="<?= esc($tag['start_period'] ?? '') ?>"
                                            data-end="<?= esc($tag['end_period'] ?? '') ?>" title="Edit produk" aria-label="Edit produk"><i class="bi bi-pencil-square" aria-hidden="true"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr id="emptyFilterState" style="display:none"><td colspan="13" class="text-center py-3">Produk tidak ditemukan</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    </div>
    </main>
    <div id="templateToast" class="alert alert-success shadow-sm py-2 px-3 mb-0">Ukuran template produk berhasil disimpan.</div>
    <div id="printSuccessToast" class="alert shadow-sm mb-0" role="status" aria-live="polite"><i class="bi bi-check-circle" aria-hidden="true"></i><span></span></div>

    <?php
    $discountForm = session()->getFlashdata('discount_form');
    $discountFormFields = ['sku_plu', 'name', 'variant', 'normal_price', 'discount_percent', 'promo_price', 'allocation_pcs', 'start_period', 'end_period'];
    $discountFormValues = [];
    if ($discountForm !== null) {
        foreach ($discountFormFields as $field) {
            $value = old($field, '', false);
            $discountFormValues[$field] = is_scalar($value) ? (string) $value : '';
        }
    }
    ?>
    <div class="modal fade" id="modalEdit" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg"><div class="modal-content">
            <form method="post" id="formEdit">
                <div class="modal-header"><h5 class="modal-title">Edit Produk</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <?php if (is_int($discountForm)): ?>
                    <div class="alert alert-danger mx-3 mt-3 mb-0" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
                <?php endif; ?>
                <div class="modal-body"><div class="row g-3">
                    <div class="col-md-6"><label class="form-label">PLU</label><input name="sku_plu" id="editSku" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label">Nama Produk</label><input name="name" id="editName" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label">Varian</label><input name="variant" id="editVariant" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Harga Normal</label><input type="number" name="normal_price" id="editPrice" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Diskon (%)</label><input type="text" inputmode="decimal" pattern="\s*(?:\+?0*[1-9][0-9]?(?:[.,]0+)?\s*)?" title="Persentase bulat 1–99 atau kosong" name="discount_percent" id="editDiscount" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Harga Promo</label><input type="number" min="0" name="promo_price" id="editPromo" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Alokasi (Pcs)</label><input type="number" min="0" name="allocation_pcs" id="editAllocation" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Awal Periode</label><input type="date" name="start_period" id="editStart" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Akhir Periode</label><input type="date" name="end_period" id="editEnd" class="form-control"></div>
                </div></div>
                <div class="modal-footer justify-content-between gap-3">
                    <div class="text-danger small me-auto"><i class="bi bi-exclamation-triangle-fill me-1"></i>
                        Template satu harga seperti Special Prize/Butcher: isi Harga Normal saja dan kosongkan Diskon/Harga Promo. A5 Discount boleh menggunakan Diskon saja.
                    </div>
                    <div class="d-flex gap-2 flex-shrink-0"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
                </div>
            </form>
        </div></div>
    </div>

    <div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg"><div class="modal-content">
            <form method="post" action="<?= base_url('pricetag/create') ?>">
                <?php if (!empty($history['id'])): ?><input type="hidden" name="import_id" value="<?= (int) $history['id'] ?>"><?php endif; ?>
                <div class="modal-header"><h5 class="modal-title">Tambah Produk</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <?php if ($discountForm === 'create'): ?>
                    <div class="alert alert-danger mx-3 mt-3 mb-0" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
                <?php endif; ?>
                <div class="modal-body"><div class="row g-3">
                    <div class="col-md-6"><label class="form-label">SKU/PLU <small class="text-muted"></small></label><input name="sku_plu" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Nama Produk</label><input name="name" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label">Varian</label><input name="variant" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Harga Normal</label><input type="number" name="normal_price" class="form-control" min="0"></div>
                    <div class="col-md-4"><label class="form-label">Diskon (%)</label><input type="text" inputmode="decimal" pattern="\s*(?:\+?0*[1-9][0-9]?(?:[.,]0+)?\s*)?" title="Persentase bulat 1–99 atau kosong" name="discount_percent" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Harga Promo</label><input type="number" name="promo_price" class="form-control" min="0"></div>
                    <div class="col-md-4"><label class="form-label">Alokasi (Pcs)</label><input type="number" name="allocation_pcs" class="form-control" min="0"></div>
                    <div class="col-md-6"><label class="form-label">Awal Periode</label><input type="date" name="start_period" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Akhir Periode</label><input type="date" name="end_period" class="form-control"></div>
                </div></div>
                <div class="modal-footer justify-content-between gap-3">
                    <div class="text-danger small me-auto"><i class="bi bi-exclamation-triangle-fill me-1"></i>
                        Template satu harga seperti Special Prize/Butcher: isi Harga Normal saja dan kosongkan Diskon/Harga Promo. A5 Discount boleh menggunakan Diskon saja.
                    </div>
                    <div class="d-flex gap-2 flex-shrink-0"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan Produk</button></div>
                </div>
            </form>
        </div></div>
    </div>
    </div>

    <!-- Modal Cetak -->
    <div class="modal fade" id="modalCetak" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <form action="<?= base_url('print-pdf') ?>" method="post" id="formCetak">
                    <?php if (!empty($history['id'])): ?>
                        <input type="hidden" name="import_id" value="<?= (int) $history['id'] ?>">
                    <?php endif; ?>
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-printer"></i>Cetak POP Price Tag</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div id="allvarPrintAlert" class="alert alert-info py-2 mb-3 d-none">Produk Tanggung dapat dipilih menggunakan template All Varian secara terpisah.</div>

                        <div id="vegetablePairPanel" class="pop-section mb-3 d-none">
                            <div class="pop-section-title">Pengaturan Vegetable Tanggung</div>
                            <div class="pop-section-desc">Centang 2 produk untuk digabungkan dalam 1 kertas POP.</div>
                            <div id="vegetablePairCandidates" class="small"></div>
                            <button type="button" id="btnGabungkanVegetable" disabled>Gabungkan 2 Produk</button>
                        </div>

                        <div id="vegetablePreviewHeader" class="pop-preview-title d-none">Preview Hasil Cetak</div>

                        <table class="table table-sm align-middle pop-preview-table">
                            <thead>
                                <tr>
                                    <th>SKU</th>
                                    <th>Produk</th>
                                    <th>Template</th>
                                    <th style="width:100px;">Qty Cetak</th>
                                    <th aria-hidden="true"></th>
                                </tr>
                            </thead>
                            <tbody id="tabelProdukTerpilih">
                                <!-- Diisi otomatis via JS -->
                            </tbody>
                        </table>
                        <div id="vegetablePrintTotals" class="pop-summary d-none"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Cetak POP Price Tag</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="print-loading-overlay" id="printLoadingOverlayStandalone" tabindex="-1" aria-hidden="true">
        <div class="print-loading-box" role="status" aria-live="polite">
            <div class="print-loading-title">Sedang membuat PDF...</div>
            <div class="print-loading-subtitle">Mohon tunggu hingga proses selesai.</div>
            <div class="print-loading-track" aria-hidden="true"><div class="print-loading-progress" id="printLoadingProgress"></div></div>
        </div>
    </div>

    <div class="modal fade" id="modalPrintNotice" tabindex="-1" aria-labelledby="printNoticeTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="btn-close print-notice-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    <div id="printNoticeIcon" class="print-notice-icon" aria-hidden="true"></div>
                    <h5 id="printNoticeTitle" class="print-notice-title"></h5>
                    <p id="printNoticeDescription" class="print-notice-description mb-0"></p>
                </div>
                <div id="printNoticeBody" class="modal-body"></div>
                <div class="modal-footer">
                    <button type="button" id="printNoticeSecondary" class="btn btn-light border"></button>
                    <button type="button" id="printNoticePrimary" class="btn btn-danger d-none"></button>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= base_url('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
    <script>
        const checkAll       = document.getElementById('checkAll');
        const productChecks  = document.querySelectorAll('.product-check');
        const btnCetak       = document.getElementById('btnCetak');
        const jumlahTerpilih = document.getElementById('jumlahTerpilih');
        const tabelBody      = document.getElementById('tabelProdukTerpilih');
        const searchProduk   = document.getElementById('searchProduk');
        const filterUkuran   = document.getElementById('filterUkuran');
        const productRows    = document.querySelectorAll('#tabelProdukDetail tbody tr');
        const bulkTemplateCount = document.getElementById('bulkTemplateCount');
        const bulkTemplateSize = document.getElementById('bulkTemplateSize');
        const btnApplyTemplate = document.getElementById('btnApplyTemplate');
        const editModal      = new bootstrap.Modal(document.getElementById('modalEdit'));
        const formEdit       = document.getElementById('formEdit');

        // Diskon dan Harga Promo adalah dua cara alternatif untuk menentukan harga akhir.
        // Saat salah satunya diisi, kosongkan yang lain agar data tidak bertentangan.
        const discountMessages = <?= json_encode(\App\Libraries\DiscountValidator::MESSAGES, JSON_HEX_TAG) ?>;
        document.querySelectorAll('#formEdit, #modalTambah form').forEach(form => {
            const discount = form.querySelector('[name="discount_percent"]');
            const promo = form.querySelector('[name="promo_price"]');
            if (!discount || !promo) return;
            discount.addEventListener('input', () => {
                discount.setCustomValidity('');
                if (discount.value.trim() !== '') promo.value = '';
            });
            discount.addEventListener('invalid', () => {
                const value = discount.value.trim().replace('−', '-').replace(',', '.');
                const numeric = /^[+-]?[0-9]+(?:\.[0-9]+)?$/.test(value);
                const amount = Number(value);
                const reason = !numeric ? 'malformed' : amount === 0 ? 'zero'
                    : amount < 0 || amount >= 100 ? 'out_of_range' : 'fraction';
                discount.setCustomValidity(discountMessages[reason]);
            });
            promo.addEventListener('input', () => {
                if (promo.value !== '') discount.value = '';
                discount.setCustomValidity('');
            });
        });

        <?php if ($discountForm !== null): ?>
        {
            const isCreate = <?= $discountForm === 'create' ? 'true' : 'false' ?>;
            const form = isCreate ? document.querySelector('#modalTambah form') : formEdit;
            const values = <?= json_encode($discountFormValues, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
            if (!isCreate) form.action = <?= json_encode(base_url('pricetag/update/' . (int) $discountForm), JSON_HEX_TAG) ?>;
            Object.entries(values).forEach(([name, value]) => { form.elements.namedItem(name).value = value; });
            bootstrap.Modal.getOrCreateInstance(form.closest('.modal')).show();
        }
        <?php endif; ?>

        const templateToast = document.getElementById('templateToast');
        const printSuccessToast = document.getElementById('printSuccessToast');
        const printNoticeElement = document.getElementById('modalPrintNotice');
        const printNoticeModal = bootstrap.Modal.getOrCreateInstance(printNoticeElement);
        const printNoticeIcon = document.getElementById('printNoticeIcon');
        const printNoticeTitle = document.getElementById('printNoticeTitle');
        const printNoticeDescription = document.getElementById('printNoticeDescription');
        const printNoticeBody = document.getElementById('printNoticeBody');
        const printNoticeSecondary = document.getElementById('printNoticeSecondary');
        const printNoticePrimary = document.getElementById('printNoticePrimary');
        const modalCetakElement = document.getElementById('modalCetak');
        const modalCetakInstance = bootstrap.Modal.getOrCreateInstance(modalCetakElement);
        const printLoadingOverlay = document.getElementById('printLoadingOverlayStandalone');
        let printNoticeRestoresPreview = false;
        let toastTimer;
        document.querySelectorAll('.template-size-form').forEach(form => {
            const select = form.querySelector('.template-size');
            <?php if ($isManualDetail): ?>
            select.disabled = false;
            const skuCell = form.closest('tr')?.querySelector('td:nth-child(5)');
            if (skuCell) { const sku = document.createElement('input'); sku.type = 'hidden'; sku.name = 'sku_plu'; sku.value = skuCell.textContent.trim(); form.appendChild(sku); }
            <?php endif; ?>
            let previousValue = select.value;
            select.addEventListener('change', async () => {
                const formData = new FormData(form);
                const wrapper = form.querySelector('.template-size-wrapper');
                const warning = form.querySelector('.template-size-warning');
                select.disabled = true;
                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: formData,
                    });
                    if (!response.ok) throw new Error('Gagal menyimpan ukuran template.');
                    previousValue = select.value;
                    wrapper.classList.toggle('is-required', select.value === '');
                    warning.classList.toggle('d-none', select.value !== '');
                    const productCheck = form.closest('tr')?.querySelector('.product-check');
                    if (productCheck) productCheck.dataset.size = select.value;
                    updateTombolCetak();
                    templateToast.className = 'alert alert-success shadow-sm py-2 px-3 mb-0';
                    templateToast.textContent = 'Ukuran template produk berhasil disimpan.';
                    templateToast.style.display = 'block';
                    clearTimeout(toastTimer);
                    toastTimer = setTimeout(() => templateToast.style.display = 'none', 2500);
                } catch (error) {
                    select.value = previousValue;
                    wrapper.classList.toggle('is-required', select.value === '');
                    warning.classList.toggle('d-none', select.value !== '');
                    templateToast.className = 'alert alert-danger shadow-sm py-2 px-3 mb-0';
                    templateToast.textContent = error.message;
                    templateToast.style.display = 'block';
                    clearTimeout(toastTimer);
                    toastTimer = setTimeout(() => { templateToast.style.display = 'none'; templateToast.className = 'alert alert-success shadow-sm py-2 px-3 mb-0'; }, 3000);
                    updateTombolCetak();
                } finally {
                    select.disabled = false;
                }
            });
        });

        document.querySelectorAll('.printed-form').forEach(form => {
            const checkbox = form.querySelector('.printed-check');
            const badge = form.querySelector('.badge');
            let previousValue = checkbox.checked;
            checkbox.addEventListener('change', async () => {
                checkbox.disabled = true;
                const selected = checkbox.checked;
                const formData = new FormData(form);
                formData.set('is_printed', selected ? '1' : '0');
                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: formData,
                    });
                    if (!response.ok) throw new Error('Status cetak gagal disimpan.');
                    previousValue = selected;
                    badge.textContent = selected ? 'Sudah' : 'Belum';
                    badge.className = `badge ${selected ? 'text-bg-success' : 'text-bg-secondary'}`;
                } catch (error) {
                    checkbox.checked = previousValue;
                    templateToast.className = 'alert alert-danger shadow-sm py-2 px-3 mb-0';
                    templateToast.textContent = error.message;
                    templateToast.style.display = 'block';
                    clearTimeout(toastTimer);
                    toastTimer = setTimeout(() => { templateToast.style.display = 'none'; templateToast.className = 'alert alert-success shadow-sm py-2 px-3 mb-0'; }, 3000);
                } finally {
                    checkbox.disabled = false;
                }
            });
        });

        function getChecked() {
            return document.querySelectorAll('.product-check:checked');
        }

        const validTemplateSizes = new Set(['kcl', 'tgg', 'mpdf', 'pricetag', 'a5', 'fresh', 'curah', 'segitiga', 'segitiga_kecil', 'vegetable_tgg']);

        function checkedProductsHaveValidTemplates() {
            return [...getChecked()].every(productCheck => validTemplateSizes.has(productCheck.dataset.size));
        }

        function getVisibleProductChecks() {
            return [...productRows]
                .filter(row => row.style.display === '')
                .map(row => row.querySelector('.product-check'))
                .filter(Boolean);
        }

        function updateTombolCetak() {
            const checkedProducts = [...getChecked()];
            const jumlah = checkedProducts.length;
            jumlahTerpilih.textContent = jumlah;
            btnCetak.disabled = jumlah === 0 || !checkedProductsHaveValidTemplates();
            bulkTemplateCount.textContent = `${jumlah} produk dipilih`;
            if (!btnApplyTemplate.dataset.running) {
                btnApplyTemplate.disabled = jumlah === 0 || bulkTemplateSize.value === '';
            }

            // Check All hanya mencerminkan produk yang sedang terlihat.
            const visibleChecks = getVisibleProductChecks();
            const visibleChecked = visibleChecks.filter(cb => cb.checked).length;
            checkAll.disabled = visibleChecks.length === 0;
            checkAll.checked = visibleChecks.length > 0 && visibleChecked === visibleChecks.length;
            checkAll.indeterminate = visibleChecked > 0 && visibleChecked < visibleChecks.length;
        }

        checkAll.addEventListener('change', function () {
            getVisibleProductChecks().forEach(checkbox => checkbox.checked = checkAll.checked);
            updateTombolCetak();
        });

        productChecks.forEach(cb => {
            cb.addEventListener('change', updateTombolCetak);
        });

        bulkTemplateSize.addEventListener('change', updateTombolCetak);

        btnApplyTemplate.addEventListener('click', async function () {
            const checkedProducts = [...getChecked()];
            const size = bulkTemplateSize.value;
            if (checkedProducts.length === 0 || size === '' || this.dataset.running) {
                updateTombolCetak();
                return;
            }

            this.dataset.running = '1';
            this.disabled = true;
            let successCount = 0;
            let failedCount = 0;
            const failures = [];

            for (const productCheck of checkedProducts) {
                const id = productCheck.dataset.id;
                const row = productCheck.closest('tr');
                const select = row?.querySelector('.template-size');
                const form = row?.querySelector('.template-size-form');
                const wrapper = row?.querySelector('.template-size-wrapper');
                const warning = row?.querySelector('.template-size-warning');

                // Endpoint lama untuk data manual ID 0 mencari berdasarkan SKU.
                // Karena SKU dapat duplikat, jangan mengirim request yang berisiko
                // mengubah produk lain yang tidak dipilih.
                if (!id || id === '0' || !form || !select) {
                    failedCount++;
                    failures.push(productCheck.dataset.sku || 'Produk tanpa ID');
                    continue;
                }

                const formData = new FormData(form);
                formData.set('template_size', size);
                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: formData,
                    });
                    const contentType = response.headers.get('content-type') || '';
                    if (!response.ok || !contentType.includes('application/json')) {
                        throw new Error('Gagal menyimpan ukuran template.');
                    }
                    const result = await response.json();
                    if (result.success !== true) {
                        throw new Error(result?.message || 'Gagal menyimpan ukuran template.');
                    }

                    select.value = size;
                    productCheck.dataset.size = size;
                    wrapper?.classList.toggle('is-required', size === '');
                    warning?.classList.toggle('d-none', size !== '');
                    successCount++;
                } catch (error) {
                    failedCount++;
                    failures.push(productCheck.dataset.sku || `ID ${id}`);
                }
            }

            delete this.dataset.running;
            updateTombolCetak();
            let message = `${successCount} produk berhasil diperbarui`;
            if (failedCount > 0) message += `, ${failedCount} gagal`;
            templateToast.className = failedCount > 0
                ? 'alert alert-warning shadow-sm py-2 px-3 mb-0'
                : 'alert alert-success shadow-sm py-2 px-3 mb-0';
            templateToast.textContent = message + (failures.length ? `. Tidak diubah: ${failures.join(', ')}` : '.');
            templateToast.style.display = 'block';
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => {
                templateToast.style.display = 'none';
                templateToast.className = 'alert alert-success shadow-sm py-2 px-3 mb-0';
            }, 5000);
        });

        document.querySelectorAll('.btn-edit').forEach(button => button.addEventListener('click', function () {
            const d = this.dataset;
            if (!d.id || d.id === '0') {
                alert('Produk ini belum memiliki ID database. Silakan simpan ulang data manual terlebih dahulu.');
                return;
            }
            formEdit.action = `<?= base_url('pricetag/update') ?>/${d.id}`;
            document.getElementById('editSku').value = d.sku;
            document.getElementById('editName').value = d.name;
            document.getElementById('editVariant').value = d.variant;
            document.getElementById('editPrice').value = d.price;
            document.getElementById('editDiscount').value = d.discount;
            document.getElementById('editDiscount').setCustomValidity('');
            document.getElementById('editPromo').value = d.promo;
            document.getElementById('editAllocation').value = d.allocation;
            document.getElementById('editStart').value = d.start;
            document.getElementById('editEnd').value = d.end;
            editModal.show();
        }));

        function filterRows({ applySizeSelection = false } = {}) {
            const keyword = searchProduk.value.trim().toLowerCase();
            const ukuran = filterUkuran.value;
            let visibleProducts = 0;

            productRows.forEach(row => {
                const checkbox = row.querySelector('.product-check');
                if (!checkbox) return;
                const sizeSelect = row.querySelector('.template-size');

                const matches = checkbox.dataset.sku.toLowerCase().includes(keyword)
                    || checkbox.dataset.name.toLowerCase().includes(keyword)
                    || checkbox.dataset.variant.toLowerCase().includes(keyword);
                const matchesSize = ukuran === 'all' || (sizeSelect && sizeSelect.value === ukuran);
                row.style.display = matches && matchesSize ? '' : 'none';
                if (matches && matchesSize) visibleProducts++;
                if (applySizeSelection && ukuran !== 'all') {
                    checkbox.checked = matchesSize;
                }
            });
            const emptyFilterState = document.getElementById('emptyFilterState');
            if (emptyFilterState) emptyFilterState.style.display = visibleProducts === 0 ? '' : 'none';
            updateTombolCetak();
        }

        searchProduk.addEventListener('input', () => filterRows());
        filterUkuran.addEventListener('change', function () {
            const url = new URL(window.location.href);
            url.searchParams.set('template', filterUkuran.value);
            url.searchParams.delete('page');
            url.searchParams.delete('per_page');
            window.location.href = url.toString();
        });
        filterRows({ applySizeSelection: true });

        let modalProducts = [];
        let vegetablePairs = [];
        let pairingSelectionOrder = [];
        let modalQty = new Map();
        let allvarByProductId = new Map();
        let discountModeByProductId = new Map();
        let modalHasVegetable = false;
        const pairPanel = document.getElementById('vegetablePairPanel');
        const pairCandidates = document.getElementById('vegetablePairCandidates');
        const btnGabungkan = document.getElementById('btnGabungkanVegetable');
        const printTotals = document.getElementById('vegetablePrintTotals');
        const printSummary = document.getElementById('vegetablePrintSummary');
        const allvarPrintAlert = document.getElementById('allvarPrintAlert');
        const escapeHtml = value => String(value ?? '').replace(/[&<>'"]/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[char]));
        const isVegetable = product => product.size === 'vegetable_tgg';
        const pairedIds = () => new Set(vegetablePairs.flatMap(pair => [pair.top.id, pair.bottom.id]));
        const pairingSelectedIds = () => pairingSelectionOrder.slice(0, 2);

        function templateLabel(size) {
            return {kcl:'Kecil', tgg:'Tanggung', mpdf:'A4', pricetag:'Price Tag', a5:'A5', fresh:'Butcher', curah:'Vegetable', segitiga:'Segitiga', segitiga_kecil:'Segitiga Kecil', vegetable_tgg:'Vegetable Tanggung'}[size] || 'Kecil';
        }

        function getPrintValidation() {
            const reasons = [];
            const sizes = new Set(modalProducts.map(product => product.size));
            const supportedSize = sizes.size === 1 && (sizes.has('kcl') || sizes.has('tgg'));
            if (!supportedSize) return { valid: true, reasons };
            modalProducts.forEach(product => {
                const allvar = allvarByProductId.get(String(product.id)) === true;
                if (!['kcl', 'tgg'].includes(product.size)) reasons.push(`${product.id}: ukuran=${product.size || '(kosong)'}`);
                const hasAllocation = Number(product.allocation || 0) > 0;
                if (allvar && hasAllocation) reasons.push(`${product.id}: All Varian dengan alokasi`);
                const discount = Number(product.discount || 0);
                const hasPromo = hasPositivePromo(product.promo);
                if (discount <= 0 && !hasPromo) reasons.push(`${product.id}: harga promo nominal tidak tersedia`);
                if (discount > 0 && (!Number.isInteger(discount) || discount > 99)) reasons.push(`${product.id}: diskon tidak valid`);
                if (discount > 0 && hasPromo) reasons.push(`${product.id}: harga promo dan diskon aktif bersamaan`);
            });
            return { valid: reasons.length === 0, reasons };
        }

        function parseFiniteNumber(value) {
            const raw = String(value ?? '').trim();
            if (raw === '' || !/^-?(?:\d+(?:\.\d+)?|\.\d+)$/.test(raw)) return null;
            const number = Number(raw);
            return Number.isFinite(number) ? number : null;
        }

        function isValidSmallTriangleDiscount(value) {
            const raw = String(value ?? '').trim();
            if (raw === '' || !/^\d+$/.test(raw)) return false;
            const number = Number(raw);
            return Number.isInteger(number) && number >= 1 && number <= 99;
        }

        function isLegacySmallTriangleDiscount(value) {
            const raw = String(value ?? '').trim();
            return raw === '' || raw === '0';
        }

        function hasPositivePromo(value) {
            const number = parseFiniteNumber(value);
            return number !== null && number > 0;
        }

        function isValidSmallTriangleProduct(product) {
            return isValidSmallTriangleDiscount(product.discount)
                || (isLegacySmallTriangleDiscount(product.discount) && hasPositivePromo(product.promo));
        }

        function smallTriangleDesignLabel(product) {
            return 'Segitiga Kecil';
        }

        function discountFields(product) {
            const {id, size, allocation, discount} = product;
            if (size === 'segitiga_kecil') return '';
            const canAllvar = size === 'tgg' && Number(allocation || 0) === 0;
            const isA4 = size === 'mpdf';
            const hasDiscountTemplate = ['kcl', 'tgg', 'a5', 'segitiga'].includes(size);
            const showDiscountInfo = Number(discount || 0) > 0 && Number(discount || 0) < 10;
            const canChooseDiscount = showDiscountInfo && hasDiscountTemplate && !isA4;
            const showA4DiscountInfo = showDiscountInfo && isA4;
            if (isVegetable(product)) return '';
            if (canChooseDiscount) {
                const discountMode = discountModeByProductId.get(String(id)) || 'show';
                return `<div class="mt-2 small"><div class="text-muted mb-1">Diskon &lt; 10%</div><label class="d-block"><input type="radio" name="discount_mode[${id}]" value="show" data-product-id="${id}" ${discountMode === 'show' ? 'checked' : ''}> Tampil diskon</label><label class="d-block"><input type="radio" name="discount_mode[${id}]" value="auto" data-product-id="${id}" ${discountMode === 'auto' ? 'checked' : ''}> Turun harga</label></div>`;
            }
            if (showA4DiscountInfo) return `<input type="hidden" name="discount_mode[${id}]" value="show">`;
            return `<input type="hidden" name="discount_mode[${id}]" value="auto">`;
        }

        function formatQty(value) {
            const number = Math.max(1, parseInt(value, 10) || 1);
            return number < 10 ? `0${number}` : String(number);
        }

        function qtyStepper(value, className, dataAttribute, hiddenName = '') {
            const hidden = hiddenName ? `<input type="hidden" name="${hiddenName}" value="${Math.max(1, parseInt(value, 10) || 1)}">` : '';
            return `${hidden}<span class="qty-stepper"><button type="button" class="qty-minus" ${dataAttribute} aria-label="Kurangi qty"><i class="bi bi-dash"></i></button><input type="number" value="${formatQty(value)}" min="1" step="1" class="${className}" ${dataAttribute} aria-label="Qty cetak"><button type="button" class="qty-plus" ${dataAttribute} aria-label="Tambah qty"><i class="bi bi-plus"></i></button></span>`;
        }

        function updateStepperStates() {
            tabelBody.querySelectorAll('.qty-stepper').forEach(stepper => {
                const input = stepper.querySelector('input[type="number"]');
                const minus = stepper.querySelector('.qty-minus');
                if (input && minus) minus.disabled = Number(input.value) <= 1;
            });
        }

        function productRow(product) {
            const id = product.id;
            const canAllvar = product.size === 'tgg' && Number(product.allocation || 0) === 0;
            const isAllvarChecked = canAllvar && allvarByProductId.get(String(id)) === true;
            const row = document.createElement('tr');
            const vegetableLabel = modalHasVegetable && isVegetable(product) ? '<div class="small text-muted">POP 1 Produk</div>' : '';
            const templateText = product.size === 'kcl' ? '<span class="text-muted">Kecil</span>' : `<span>${product.size === 'segitiga_kecil' ? smallTriangleDesignLabel(product) : templateLabel(product.size)}</span>`;
            row.innerHTML = `<td>${escapeHtml(product.sku)}<input type="hidden" name="tag_ids[]" value="${escapeHtml(id)}"></td><td>${escapeHtml(product.name)}${product.variant ? ' - ' + escapeHtml(product.variant) : ''}${vegetableLabel}</td><td><input type="hidden" name="size[${escapeHtml(id)}]" value="${escapeHtml(product.size)}">${product.size === 'tgg' ? `<label class="form-check mb-0"><input type="checkbox" name="allvar[${escapeHtml(id)}]" value="1" class="form-check-input allvar-product" data-product-id="${escapeHtml(id)}" ${isAllvarChecked ? 'checked' : ''} ${canAllvar ? '' : 'disabled'}><span class="form-check-label">All Varian</span></label>` : templateText}${discountFields(product)}</td><td class="text-center">${qtyStepper(modalQty.get(id) || 1, 'modal-qty', `data-product-id="${escapeHtml(id)}"`, `qty[${escapeHtml(id)}]` )}</td><td class="text-center"><button type="button" class="remove-print-product" data-product-id="${escapeHtml(id)}" title="Keluarkan dari daftar cetak" aria-label="Keluarkan dari daftar cetak"><i class="bi bi-x-lg" aria-hidden="true"></i></button></td>`;
            return row;
        }

        function pairRow(pair, pairIndex) {
            const row = document.createElement('tr');
            const top = pair.top, bottom = pair.bottom;
            row.innerHTML = `<td>${escapeHtml(top.sku)}<br>${escapeHtml(bottom.sku)}<input type="hidden" name="tag_ids[]" value="${escapeHtml(top.id)}"><input type="hidden" name="tag_ids[]" value="${escapeHtml(bottom.id)}"><input type="hidden" name="size[${escapeHtml(top.id)}]" value="vegetable_tgg"><input type="hidden" name="size[${escapeHtml(bottom.id)}]" value="vegetable_tgg"></td><td><div class="pair-product-group"><div>${escapeHtml(top.name)}</div><div>${escapeHtml(bottom.name)}</div><button type="button" class="split-pair" data-pair-index="${pairIndex}"><i class="bi bi-link-45deg"></i><span>Pisahkan</span></button></div></td><td><span class="pair-template-group"><span>Vegetable Tanggung</span><span class="pair-marker"><i class="bi bi-layers"></i>2 Produk / POP</span></span><input type="hidden" name="vegetable_pairs[${pairIndex}][top_id]" value="${escapeHtml(top.id)}"><input type="hidden" name="vegetable_pairs[${pairIndex}][bottom_id]" value="${escapeHtml(bottom.id)}"><input type="hidden" name="vegetable_pairs[${pairIndex}][qty]" value="${escapeHtml(pair.qty)}"></td><td class="text-center">${qtyStepper(pair.qty, 'modal-pair-qty', `data-pair-index="${pairIndex}"`)}</td><td></td>`;
            return row;
        }

        function renderPairCandidates() {
            const vegProducts = modalProducts.filter(isVegetable);
            pairPanel.classList.toggle('d-none', vegProducts.length < 2);
            const used = pairedIds();
            pairCandidates.innerHTML = vegProducts.length < 2 ? '' : vegProducts.map(product => `<label class="vegetable-pair-candidate ${used.has(product.id) ? 'is-paired' : ''}"><input type="checkbox" class="vegetable-pair-check" value="${escapeHtml(product.id)}" ${used.has(product.id) ? 'disabled' : ''}><span class="vegetable-candidate-text">${escapeHtml(product.name)}<span class="vegetable-candidate-plu">PLU: ${escapeHtml(product.sku)}</span></span><span class="vegetable-candidate-status ${used.has(product.id) ? 'is-paired' : ''}">${used.has(product.id) ? '2 Produk' : '1 Produk'}</span></label>`).join('');
            document.querySelectorAll('.vegetable-pair-check').forEach(input => input.addEventListener('change', () => {
                const id = String(input.value);
                pairingSelectionOrder = pairingSelectionOrder.filter(selectedId => String(selectedId) !== id);
                if (input.checked) pairingSelectionOrder.push(id);
                updatePairButton();
            }));
            updatePairButton();
        }

        function updatePairButton() {
            btnGabungkan.disabled = pairingSelectionOrder.length !== 2;
        }

        function removeProductFromPrintList(productId) {
            const id = String(productId);
            if (pairedIds().has(id)) return;

            modalProducts = modalProducts.filter(product => String(product.id) !== id);
            modalQty.delete(productId);
            allvarByProductId.delete(id);
            discountModeByProductId.delete(id);
            pairingSelectionOrder = pairingSelectionOrder.filter(selectedId => String(selectedId) !== id);

            const checkbox = [...productChecks].find(productCheck => String(productCheck.dataset.id) === id);
            if (checkbox) checkbox.checked = false;

            renderPreview();
            updateTombolCetak();
            if (modalProducts.length === 0) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCetak')).hide();
            }
        }

        function renderPreview() {
            tabelBody.innerHTML = '';
            document.getElementById('vegetablePreviewHeader').classList.toggle('d-none', modalProducts.length === 0);
            printTotals.classList.toggle('d-none', modalProducts.length === 0);
            printTotals.classList.toggle('border-top', modalHasVegetable);
            const used = pairedIds();
            modalProducts.forEach(product => {
                const pairIndex = vegetablePairs.findIndex(pair => pair.top.id === product.id);
                if (pairIndex >= 0) { const pair = vegetablePairs[pairIndex]; tabelBody.appendChild(pairRow(pair, pairIndex)); return; }
                if (used.has(product.id)) return;
                tabelBody.appendChild(productRow(product));
            });
            tabelBody.querySelectorAll('.allvar-product').forEach(input => input.addEventListener('change', () => {
                allvarByProductId.set(String(input.dataset.productId), input.checked);
            }));
            tabelBody.querySelectorAll('input[type="radio"][name^="discount_mode["]').forEach(input => input.addEventListener('change', () => {
                if (input.checked) discountModeByProductId.set(String(input.dataset.productId), input.value);
            }));
            renderPairCandidates();
            const singleCount = modalProducts.filter(product => !used.has(product.id)).reduce((total, product) => total + Number(modalQty.get(product.id) || 1), 0);
            const pairCount = vegetablePairs.reduce((total, pair) => total + Number(pair.qty || 0), 0);
            printTotals.innerHTML = modalHasVegetable ? `<div class="pop-summary-lines"><div>POP 1 Produk: <strong>${singleCount} lembar</strong></div><div>POP 2 Produk: <strong>${pairCount} lembar</strong></div></div><div class="pop-summary-total">Total: ${singleCount + pairCount} lembar</div>` : `<div>Produk Terpilih: <strong>${modalProducts.length}</strong> produk</div><div class="pop-summary-total">Total Qty Cetak: ${singleCount + pairCount} POP</div>`;
            printTotals.classList.remove('d-none');
            tabelBody.querySelectorAll('.modal-qty').forEach(input => input.addEventListener('change', () => { const value = Number(input.value); if (Number.isInteger(value) && value > 0) modalQty.set(input.dataset.productId, value); else modalQty.set(input.dataset.productId, 1); renderPreview(); }));
            tabelBody.querySelectorAll('.modal-pair-qty').forEach(input => input.addEventListener('change', () => { const value = Number(input.value); const index = Number(input.dataset.pairIndex); if (Number.isInteger(value) && value > 0) vegetablePairs[index].qty = value; else vegetablePairs[index].qty = 1; renderPreview(); }));
            tabelBody.querySelectorAll('.qty-plus, .qty-minus').forEach(button => button.addEventListener('click', () => { const input = button.parentElement.querySelector('input[type="number"]'); const value = Math.max(1, (parseInt(input.value, 10) || 1) + (button.classList.contains('qty-plus') ? 1 : -1)); input.value = formatQty(value); input.dispatchEvent(new Event('change', {bubbles:true})); }));
            tabelBody.querySelectorAll('.qty-stepper input').forEach(input => { const value = Number(input.value); input.value = Number.isInteger(value) && value > 0 ? formatQty(value) : '01'; input.addEventListener('focus', () => input.select()); input.addEventListener('blur', () => { if (!/^\d+$/.test(input.value) || Number(input.value) < 1) { input.value = '01'; input.dispatchEvent(new Event('change', {bubbles:true})); } }); });
            tabelBody.querySelectorAll('.split-pair').forEach(button => button.addEventListener('click', () => { const index = Number(button.dataset.pairIndex); const pair = vegetablePairs[index]; modalQty.set(pair.top.id, pair.topQty); modalQty.set(pair.bottom.id, pair.bottomQty); vegetablePairs.splice(index, 1); renderPreview(); }));
            tabelBody.querySelectorAll('.remove-print-product').forEach(button => button.addEventListener('click', () => removeProductFromPrintList(button.dataset.productId)));
            updateStepperStates();
        }

        btnGabungkan.addEventListener('click', () => {
            const selected = pairingSelectedIds();
            if (selected.length !== 2) return;
            const top = modalProducts.find(product => String(product.id) === String(selected[0]));
            const bottom = modalProducts.find(product => String(product.id) === String(selected[1]));
            if (!top || !bottom || !isVegetable(top) || !isVegetable(bottom) || top.id === bottom.id) { tampilkanErrorCetak('Pilih tepat dua produk Vegetable Tanggung yang belum berpasangan.'); return; }
            const pair = {top, bottom, topQty: Number(modalQty.get(top.id) || 1), bottomQty: Number(modalQty.get(bottom.id) || 1), qty: 1};
            vegetablePairs.push(pair);
            pairingSelectionOrder = [];
            renderPreview();
        });

        // Bangun isi modal setiap kali tombol Cetak ditekan.
        btnCetak.addEventListener('click', function () {
            const checkedProducts = [...getChecked()];
            if (checkedProducts.some(cb => !cb.dataset.size)) { tampilkanErrorCetak('Pastikan produk sudah memilih ukuran template.'); return; }
            modalProducts = checkedProducts.map(cb => ({id: cb.dataset.id, sku: cb.dataset.sku, name: cb.dataset.name, variant: cb.dataset.variant, size: cb.dataset.size, allocation: cb.dataset.allocation, discount: cb.dataset.discount, promo: cb.dataset.promo, start_period: cb.dataset.startPeriod, end_period: cb.dataset.endPeriod}));
            vegetablePairs = [];
            pairingSelectionOrder = [];
            modalQty = new Map(modalProducts.map(product => [product.id, 1]));
            allvarByProductId = new Map(modalProducts.map(product => [String(product.id), false]));
            discountModeByProductId = new Map(modalProducts.map(product => [String(product.id), 'show']));
            modalHasVegetable = modalProducts.some(isVegetable);
            allvarPrintAlert.classList.toggle('d-none', !modalProducts.some(product => product.size === 'tgg' && Number(product.allocation || 0) === 0));
            document.getElementById('vegetablePreviewHeader').classList.toggle('d-none', modalProducts.length === 0);
            renderPreview();
            const sizes = modalProducts.map(product => product.size);
            const hasMpdf = sizes.some(size => ['mpdf', 'pricetag', 'a5', 'fresh', 'curah', 'segitiga', 'segitiga_kecil', 'vegetable_tgg'].includes(size));
            document.getElementById('formCetak').action = hasMpdf ? '<?= base_url('print-mpdf') ?>' : '<?= base_url('print-pdf') ?>';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCetak')).show();
        });

        function clearPrintNoticeNode(node) {
            while (node.firstChild) node.removeChild(node.firstChild);
        }

        function makePrintNoticeText(tag, className, value) {
            const element = document.createElement(tag);
            element.className = className;
            element.textContent = value == null ? '' : String(value);
            return element;
        }

        function formatPrintDate(value) {
            if (!value) return '';
            const parts = String(value).slice(0, 10).split('-');
            if (parts.length !== 3) return String(value);
            const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            return `${parts[2]} ${months[Number(parts[1]) - 1] || parts[1]} ${parts[0]}`;
        }

        function formatPrintCurrency(value) {
            if (value === null || value === undefined || value === '') return 'Belum diisi';
            const numeric = Number(value);
            return Number.isFinite(numeric) ? `Rp${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(numeric)}` : String(value);
        }

        function formatBlockingValue(key, value) {
            if (value === null || value === '') return 'Belum diisi';
            if (key === 'normal_price' || key === 'promo_price' || key === 'effective_promo_price') return formatPrintCurrency(value);
            if (key === 'discount_percent') return `${value}%`;
            if (key === 'allocation_pcs') return `${value} Pcs`;
            if (key === 'start_period' || key === 'end_period') return formatPrintDate(value);
            if (key === 'allvar') return value === true ? 'Aktif' : 'Tidak aktif';
            return String(value);
        }

        async function showPrintNotice(options) {
            const type = options.type || 'danger';
            printNoticeElement.classList.remove('is-danger', 'is-warning', 'is-success');
            printNoticeElement.classList.add(`is-${type}`);
            printNoticeElement.classList.toggle('is-rejection', options.variant === 'rejection');
            printNoticeElement.classList.toggle('is-technical', options.variant === 'technical');
            printNoticeElement.classList.toggle('is-connection', options.variant === 'connection');
            printNoticeIcon.classList.remove('is-danger', 'is-warning', 'is-success');
            printNoticeIcon.classList.add(`is-${type}`);
            clearPrintNoticeNode(printNoticeIcon);
            const icon = document.createElement('i');
            icon.className = options.icon || 'bi bi-x-circle';
            printNoticeIcon.appendChild(icon);
            printNoticeTitle.textContent = options.title || '';
            printNoticeDescription.textContent = options.description || '';
            clearPrintNoticeNode(printNoticeBody);

            if (options.summary) {
                const summary = document.createElement('div');
                summary.className = 'print-notice-summary';
                Object.entries(options.summary).forEach(([label, value]) => {
                    const item = document.createElement('div');
                    item.className = 'print-notice-summary-item';
                    const summaryIcon = document.createElement('i');
                    summaryIcon.className = `print-notice-summary-icon ${value.className || ''} ${value.icon || 'bi bi-box'}`;
                    item.appendChild(summaryIcon);
                    const summaryCopy = document.createElement('div');
                    summaryCopy.appendChild(makePrintNoticeText('span', 'print-notice-summary-label', label));
                    const valueElement = makePrintNoticeText('strong', 'print-notice-summary-value', value.value ?? value);
                    if (value.className) valueElement.classList.add(value.className);
                    summaryCopy.appendChild(valueElement);
                    item.appendChild(summaryCopy);
                    summary.appendChild(item);
                });
                printNoticeBody.appendChild(summary);
            }

            const items = Array.isArray(options.items) ? options.items : [];
            if (items.length) {
                const list = document.createElement('div');
                list.className = 'print-notice-list';
                items.forEach(item => {
                    const card = document.createElement('div');
                    card.className = 'print-notice-card';
                    const cardHeader = document.createElement('div');
                    cardHeader.className = 'print-notice-card-header';
                    const heading = document.createElement('div');
                    heading.className = 'print-notice-card-heading';
                    if (item.name) heading.appendChild(makePrintNoticeText('div', 'print-notice-card-title', item.name));
                    if (item.meta) heading.appendChild(makePrintNoticeText('div', 'print-notice-card-meta', item.meta));
                    cardHeader.appendChild(heading);
                    if (item.badge && !(Array.isArray(item.sections) && item.sections.length)) {
                        const badge = document.createElement('span');
                        badge.className = `print-notice-badge ${item.badgeClass || ''}`;
                        const badgeIcon = document.createElement('i');
                        badgeIcon.className = item.badgeIcon || 'bi bi-exclamation-circle';
                        badge.appendChild(badgeIcon);
                        badge.appendChild(document.createTextNode(item.badge));
                        cardHeader.appendChild(badge);
                    }
                    if (options.variant !== 'connection' || item.name || item.meta || item.badge) card.appendChild(cardHeader);
                    if (Array.isArray(item.sections) && item.sections.length) {
                        item.sections.forEach((section, sectionIndex) => {
                            const previousSection = item.sections[sectionIndex - 1];
                            if (previousSection) {
                                const divider = document.createElement('div');
                                divider.className = 'print-notice-section-divider';
                                card.appendChild(divider);
                            }
                            const sectionHeader = document.createElement('div');
                            sectionHeader.className = `print-notice-section-header ${section.tone === 'warning' ? 'is-warning' : 'is-danger'}`;
                            if (!previousSection || previousSection.tone !== section.tone) sectionHeader.appendChild(makePrintNoticeText('strong', 'print-notice-section-title', section.title));
                            const badges = Array.isArray(section.badges) ? section.badges : (section.badge ? [section.badge] : []);
                            if (badges.length) {
                                const badgeGroup = document.createElement('div');
                                badgeGroup.className = 'print-notice-section-badges';
                                badges.forEach(badgeText => {
                                    const sectionBadge = document.createElement('span');
                                    sectionBadge.className = `print-notice-badge ${section.tone === 'warning' ? 'is-warning' : ''}`;
                                    const sectionBadgeIcon = document.createElement('i');
                                    sectionBadgeIcon.className = section.icon || (section.tone === 'warning' ? 'bi bi-exclamation-triangle' : 'bi bi-x-circle');
                                    sectionBadge.appendChild(sectionBadgeIcon);
                                    sectionBadge.appendChild(document.createTextNode(badgeText));
                                    badgeGroup.appendChild(sectionBadge);
                                });
                                sectionHeader.appendChild(badgeGroup);
                            }
                            card.appendChild(sectionHeader);
                            if ((section.values || []).length || section.detail) {
                                const info = document.createElement('div');
                                info.className = 'print-notice-section-info';
                                const infoIcon = document.createElement('i');
                                infoIcon.className = 'bi bi-info-circle';
                                info.appendChild(infoIcon);
                                const infoCopy = document.createElement('div');
                                (section.values || []).forEach(line => {
                                    const valueLine = document.createElement('div');
                                    valueLine.className = 'print-notice-section-value';
                                    valueLine.appendChild(document.createTextNode(`${line.label}: `));
                                    valueLine.appendChild(makePrintNoticeText('strong', line.tone === 'warning' ? 'text-warning' : (line.emphasis ? 'text-danger' : ''), line.value));
                                    infoCopy.appendChild(valueLine);
                                });
                                if (section.detail) infoCopy.appendChild(makePrintNoticeText('div', 'print-notice-section-detail', section.detail));
                                info.appendChild(infoCopy);
                                card.appendChild(info);
                            }
                            if (section.solution) {
                                const solution = document.createElement('div');
                                const isSingleLineSolution = !String(section.solution).includes('\n');
                                solution.className = `print-notice-info-line print-notice-solution print-notice-section-solution ${section.tone === 'warning' ? 'is-warning' : 'is-danger'}${isSingleLineSolution ? ' is-single-line' : ''}`;
                                const solutionIcon = document.createElement('i');
                                solutionIcon.className = 'bi bi-lightbulb';
                                solution.appendChild(solutionIcon);
                                solution.appendChild(makePrintNoticeText('div', 'print-notice-card-detail', section.solution));
                                card.appendChild(solution);
                            }
                        });
                    } else if (item.detail) {
                        const detail = document.createElement('div');
                        detail.className = 'print-notice-info-line';
                        const detailIcon = document.createElement('i');
                        detailIcon.className = item.detailIcon || 'bi bi-info-circle';
                        detail.appendChild(detailIcon);
                        const detailCopy = document.createElement('div');
                        detailCopy.className = 'print-notice-card-detail';
                        if (Array.isArray(item.detailLines) && item.detailLines.length) {
                            item.detailLines.forEach(line => {
                                const lineElement = document.createElement('div');
                                lineElement.appendChild(document.createTextNode(`${line.label}: `));
                                const valueElement = makePrintNoticeText('strong', line.color === 'warning' ? 'text-warning' : (line.emphasis ? 'text-danger' : ''), line.value);
                                lineElement.appendChild(valueElement);
                                detailCopy.appendChild(lineElement);
                            });
                            if (item.detail) detailCopy.appendChild(makePrintNoticeText('div', '', item.detail));
                        } else {
                            detailCopy.textContent = item.detail;
                        }
                        detail.appendChild(detailCopy);
                        card.appendChild(detail);
                    }
                    if (item.solution) {
                        const solution = document.createElement('div');
                        solution.className = 'print-notice-info-line print-notice-solution';
                        const solutionIcon = document.createElement('i');
                        solutionIcon.className = 'bi bi-lightbulb';
                        solution.appendChild(solutionIcon);
                        const solutionCopy = document.createElement('div');
                        solutionCopy.className = 'print-notice-card-detail';
                        solutionCopy.appendChild(document.createTextNode(item.solution));
                        solution.appendChild(solutionCopy);
                        card.appendChild(solution);
                    }
                    list.appendChild(card);
                });
                printNoticeBody.appendChild(list);
            }

            printNoticeSecondary.textContent = options.secondaryText || 'Kembali ke Preview';
            printNoticePrimary.classList.toggle('d-none', !options.confirmable);
            clearPrintNoticeNode(printNoticePrimary);
            if (options.confirmable) {
                const printer = document.createElement('i');
                printer.className = 'bi bi-printer me-1';
                printNoticePrimary.appendChild(printer);
                printNoticePrimary.appendChild(document.createTextNode(options.primaryText || 'Tetap Cetak'));
            }
            const showNotice = () => printNoticeModal.show();
            printNoticeRestoresPreview = options.restorePreview !== false;
            if (modalCetakElement.classList.contains('show')) {
                await new Promise(resolve => {
                    modalCetakElement.addEventListener('hidden.bs.modal', resolve, { once: true });
                    modalCetakInstance.hide();
                });
            }
            showNotice();

            if (!options.confirmable) {
                printNoticeSecondary.onclick = () => printNoticeModal.hide();
                printNoticeElement.addEventListener('hidden.bs.modal', () => {
                    if (printNoticeRestoresPreview) {
                        printNoticeRestoresPreview = false;
                        modalCetakInstance.show();
                    }
                }, { once: true });
                return Promise.resolve(false);
            }
            return new Promise(resolve => {
                let settled = false;
                let selectedValue = false;
                const onHidden = () => {
                    printNoticeElement.removeEventListener('hidden.bs.modal', onHidden);
                    if (printNoticeRestoresPreview) {
                        printNoticeRestoresPreview = false;
                        modalCetakInstance.show();
                    }
                    resolve(selectedValue);
                };
                const settle = value => {
                    if (settled) return;
                    settled = true;
                    selectedValue = value;
                    if (value && options.restorePreviewOnConfirm === false) printNoticeRestoresPreview = false;
                    printNoticeModal.hide();
                };
                printNoticeElement.addEventListener('hidden.bs.modal', onHidden);
                printNoticeSecondary.onclick = () => settle(false);
                printNoticePrimary.onclick = () => settle(true);
            });
        }

        function showPrintRejection(errorOrMessage) {
            endPrintLoading();
            const error = typeof errorOrMessage === 'string' ? { message: errorOrMessage } : (errorOrMessage || {});
            const problemLabels = {
                invalid_normal_price: 'Harga normal tidak sesuai', promo_not_lower_than_normal: 'Harga promo tidak sesuai',
                missing_product_name: 'Nama produk belum diisi', invalid_print_discount: 'Diskon tidak sesuai',
                missing_promotion: 'Program promo belum lengkap', missing_end_period: 'Akhir periode belum diisi',
                invalid_end_period: 'Tanggal periode tidak sesuai', invalid_start_period: 'Tanggal periode tidak sesuai',
                period_order_invalid: 'Urutan periode tidak valid', negative_print_value: 'Nilai produk tidak valid',
                vegetable_discount_forbidden: 'Diskon tidak diizinkan', promo_forbidden: 'Harga promo tidak diizinkan',
                promotion_forbidden: 'Program promo tidak diizinkan', allvar_allocation_conflict: 'All Varian dan alokasi terisi bersamaan',
                invalid_effective_promo: 'Harga promo tidak sesuai', conflicting_print_promotion: 'Harga promo dan diskon terisi bersamaan',
            };
            const problemDetails = {
                invalid_normal_price: 'Harga normal harus lebih dari Rp0.',
                promo_not_lower_than_normal: 'Harga promo harus lebih rendah dari harga normal.',
                missing_product_name: '', missing_promotion: 'Isi harga promo atau diskon sesuai ketentuan template.',
                missing_end_period: '', invalid_end_period: 'Periksa kembali format tanggal.',
                invalid_start_period: 'Periksa kembali format tanggal.', period_order_invalid: 'Awal periode tidak boleh setelah akhir periode.',
                negative_print_value: 'Harga dan alokasi tidak boleh kurang dari 0.',
                vegetable_discount_forbidden: 'Template Vegetable menggunakan harga promo dalam rupiah, bukan persentase diskon.',
                promo_forbidden: 'Template Vegetable Tanggung menggunakan harga normal.',
                promotion_forbidden: 'Template ini tidak menggunakan harga promo atau diskon.',
                allvar_allocation_conflict: '', invalid_effective_promo: 'Hasil perhitungan harga promo tidak memenuhi ketentuan template.',
                conflicting_print_promotion: '',
            };
            const problemSolutions = {
                invalid_normal_price: 'Perbaiki harga normal melalui Detail Input.',
                promo_not_lower_than_normal: 'Perbaiki harga promo melalui Detail Input.',
                missing_product_name: 'Isi nama produk melalui Detail Input.', invalid_print_discount: 'Perbaiki persentase diskon melalui Detail Input.',
                missing_promotion: 'Isi program promo melalui Detail Input sesuai ketentuan template.', missing_end_period: 'Isi akhir periode melalui Detail Input.',
                invalid_end_period: 'Perbaiki akhir periode melalui Detail Input.', invalid_start_period: 'Perbaiki awal periode melalui Detail Input.',
                period_order_invalid: 'Sesuaikan periode promosi melalui Detail Input.', negative_print_value: 'Perbaiki nilai harga atau alokasi melalui Detail Input.',
                vegetable_discount_forbidden: 'Sesuaikan program promo melalui Detail Input sesuai ketentuan template Vegetable.', promo_forbidden: 'Kosongkan harga promo melalui Detail Input.',
                promotion_forbidden: 'Sesuaikan data promo melalui Detail Input sesuai ketentuan template.', allvar_allocation_conflict: 'Pilih All Varian atau gunakan alokasi.',
                invalid_effective_promo: 'Periksa harga normal dan persentase diskon melalui Detail Input.', conflicting_print_promotion: 'Pilih salah satu, harga promo atau diskon, melalui Detail Input.',
            };
            const grouped = new Map();
            (Array.isArray(error.products) ? error.products : []).forEach(product => {
                const id = String(product.id ?? product.plu ?? product.name ?? grouped.size);
                const existing = grouped.get(id) || { ...product, problems: [], solutions: [], warnings: [] };
                const problems = Array.isArray(product.problems) ? product.problems : (Array.isArray(product.errors) ? product.errors : []);
                const solutions = Array.isArray(product.solutions) ? product.solutions : [];
                existing.problems.push(...problems);
                existing.solutions.push(...solutions);
                grouped.set(id, existing);
            });
            (Array.isArray(error.warnings) ? error.warnings : []).forEach(warning => {
                const id = String(warning.id ?? warning.plu ?? warning.name ?? grouped.size);
                const existing = grouped.get(id) || { id: warning.id, name: warning.name, plu: warning.plu, template: warning.template, problems: [], solutions: [], warnings: [] };
                existing.warnings.push(warning);
                grouped.set(id, existing);
            });
            const items = [];
            grouped.forEach(product => {
                const problems = product.problems;
                const warnings = Array.isArray(product.warnings) ? product.warnings : [];
                const firstCode = problems[0]?.code || error.code;
                const previewProduct = modalProducts.find(candidate => String(candidate.id) === String(product.id));
                const template = product.template || previewProduct?.size;
                const errorDetail = problems.map(problem => {
                    const label = problemLabels[problem.code] || problem.code || 'Data produk tidak valid';
                    return problemDetails[problem.code] ?? problem.message ?? `Periksa data produk sesuai ketentuan template (${label.toLowerCase()}).`;
                }).join('\n');
                const mappedSolutions = problems.map(problem => problemSolutions[problem.code] || '').filter(Boolean);
                const solution = (mappedSolutions.length ? mappedSolutions : product.solutions).filter((value, index, all) => value && all.indexOf(value) === index).join('\n');
                const detailLines = [];
                problems.forEach(problem => {
                    const values = problem && problem.values && typeof problem.values === 'object' ? problem.values : {};
                    const valueLabels = { normal_price: 'Harga normal', promo_price: 'Harga promo', effective_promo_price: 'Harga promo hasil perhitungan', discount_percent: 'Diskon', start_period: 'Awal periode', end_period: 'Akhir periode', allocation_pcs: 'Alokasi', allvar: 'All Varian', name: 'Nama produk' };
                    Object.entries(values).forEach(([key, value]) => {
                        if (!Object.prototype.hasOwnProperty.call(valueLabels, key)) return;
                        let emphasis = false;
                        if (problem.code === 'invalid_normal_price') emphasis = key === 'normal_price';
                        else if (problem.code === 'promo_not_lower_than_normal') emphasis = key === 'promo_price';
                        else if (problem.code === 'invalid_print_discount') emphasis = key === 'discount_percent';
                        else if (problem.code === 'conflicting_print_promotion') emphasis = key === 'promo_price' || key === 'discount_percent';
                        else if (problem.code === 'missing_product_name') emphasis = key === 'name' && (value === null || value === '');
                        else if (problem.code === 'missing_end_period' || problem.code === 'invalid_end_period') emphasis = key === 'end_period';
                        else if (problem.code === 'invalid_start_period') emphasis = key === 'start_period';
                        else if (problem.code === 'negative_print_value') emphasis = typeof value === 'number' ? value < 0 : /^-/.test(String(value));
                        else if (problem.code === 'invalid_effective_promo') emphasis = key === 'effective_promo_price';
                        else if (problem.code === 'period_order_invalid') emphasis = key === 'start_period' || key === 'end_period';
                        else if (problem.code === 'allvar_allocation_conflict') emphasis = key === 'allvar' || key === 'allocation_pcs';
                        detailLines.push({ label: valueLabels[key], value: formatBlockingValue(key, value), emphasis });
                    });
                });
                if (firstCode === 'invalid_print_discount' && Object.prototype.hasOwnProperty.call(product, 'discount_percent')) {
                    if (!detailLines.some(line => line.label === 'Diskon')) detailLines.push({ label: 'Diskon', value: product.discount_percent === null || product.discount_percent === '' ? 'Belum diisi' : `${product.discount_percent}%`, emphasis: true });
                }
                if ((firstCode === 'conflicting_print_promotion' || firstCode === 'promo_not_lower_than_normal') && Object.prototype.hasOwnProperty.call(product, 'promo_price')) {
                    if (!detailLines.some(line => line.label === 'Harga promo')) detailLines.push({ label: 'Harga promo', value: formatPrintCurrency(product.promo_price), emphasis: true });
                }
                if (firstCode === 'conflicting_print_promotion' && Object.prototype.hasOwnProperty.call(product, 'discount_percent')) {
                    if (!detailLines.some(line => line.label === 'Diskon')) detailLines.push({ label: 'Diskon', value: product.discount_percent === null || product.discount_percent === '' ? 'Belum diisi' : `${product.discount_percent}%`, emphasis: true });
                }
                const warningDetails = warnings.map(warning => {
                    const values = warning.values && typeof warning.values === 'object' ? warning.values : {};
                    if (warning.code === 'expired_end_period' && Object.prototype.hasOwnProperty.call(values, 'end_period')) {
                        return '';
                    }
                    return warning.code === 'empty_variant' ? '' : (warning.message || 'Periksa data produk.');
                }).filter(Boolean);
                const warningSolutions = warnings.map(warning => {
                    if (warning.code === 'expired_end_period') return 'Periksa kembali tanggal akhir periode promo.';
                    if (warning.code === 'empty_variant') return 'Template ini menyediakan baris khusus untuk varian. Isi jika diperlukan.';
                    return 'Periksa kembali data produk sebelum mencetak.';
                });
                warnings.forEach(warning => {
                    const values = warning.values && typeof warning.values === 'object' ? warning.values : {};
                    if (warning.code === 'expired_end_period' && Object.prototype.hasOwnProperty.call(values, 'end_period')) {
                        detailLines.push({ label: 'Akhir periode', value: formatPrintDate(values.end_period), color: 'warning' });
                    } else if (warning.code === 'empty_variant' && Object.prototype.hasOwnProperty.call(values, 'variant')) {
                        detailLines.push({ label: 'Varian', value: formatBlockingValue('variant', values.variant), color: 'warning' });
                    }
                });
                const warningText = warnings.length ? ['Perlu diperiksa', ...warningDetails].join('\n') : '';
                const combinedDetail = [errorDetail ? `Wajib diperbaiki\n${errorDetail}` : '', warningText].filter(Boolean).join('\n\n');
                const combinedSolution = [...(solution ? solution.split('\n') : []), ...warningSolutions].filter((value, index, all) => value && all.indexOf(value) === index).join('\n');
                const sectionValueLabels = { normal_price: 'Harga normal', promo_price: 'Harga promo', effective_promo_price: 'Harga promo hasil perhitungan', discount_percent: 'Diskon', start_period: 'Awal periode', end_period: 'Akhir periode', allocation_pcs: 'Alokasi', allvar: 'All Varian', name: 'Nama produk' };
                const makeErrorSection = (problem, problemIndex) => {
                    const values = problem.values && typeof problem.values === 'object' ? problem.values : {};
                    const sectionValues = Object.entries(values).filter(([key]) => Object.prototype.hasOwnProperty.call(sectionValueLabels, key)).map(([key, value]) => ({
                        label: sectionValueLabels[key], value: formatBlockingValue(key, value), emphasis: problem.code === 'invalid_normal_price' ? key === 'normal_price' : problem.code === 'promo_not_lower_than_normal' ? key === 'promo_price' : problem.code === 'invalid_print_discount' ? key === 'discount_percent' : problem.code === 'conflicting_print_promotion' ? ['promo_price', 'discount_percent'].includes(key) : problem.code === 'invalid_effective_promo' ? key === 'effective_promo_price' : false,
                    }));
                    return { tone: 'danger', title: 'Wajib diperbaiki', badge: problemLabels[problem.code] || problem.code || 'Data produk tidak valid', detail: problemDetails[problem.code] ?? problem.message, values: sectionValues, solution: problemSolutions[problem.code] || product.solutions[problemIndex] || '' };
                };
                const sections = problems.map(makeErrorSection);
                if (warnings.length) {
                    const warningBadges = [];
                    const warningValues = [];
                    const warningSolutionsForSection = [];
                    warnings.forEach(warning => {
                        const values = warning.values && typeof warning.values === 'object' ? warning.values : {};
                        warningBadges.push(warning.code === 'expired_end_period' ? 'Periode sudah berakhir' : warning.code === 'empty_variant' ? 'Varian belum diisi' : 'Perlu diperiksa');
                        if (warning.code === 'expired_end_period' && Object.prototype.hasOwnProperty.call(values, 'end_period')) warningValues.push({ label: 'Akhir periode', value: formatPrintDate(values.end_period), tone: 'warning' });
                        if (warning.code === 'empty_variant' && Object.prototype.hasOwnProperty.call(values, 'variant')) warningValues.push({ label: 'Varian', value: formatBlockingValue('variant', values.variant), tone: 'warning' });
                        warningSolutionsForSection.push(warning.code === 'expired_end_period' ? 'Periksa kembali tanggal akhir periode promo.' : warning.code === 'empty_variant' ? 'Template ini menyediakan baris khusus untuk varian. Isi jika diperlukan.' : 'Periksa kembali data produk sebelum mencetak.');
                    });
                    sections.push({ tone: 'warning', title: 'Perlu diperiksa', badges: warningBadges, detail: '', values: warningValues, solution: warningSolutionsForSection.filter((value, index, all) => all.indexOf(value) === index).join('\n') });
                }
                items.push({
                    name: product.name || `Produk ID ${product.id || '-'}`,
                    meta: [product.plu ? `PLU: ${product.plu}` : '', template ? templateLabel(template) : ''].filter(Boolean).join(' · '),
                    badge: problems.length ? (problemLabels[firstCode] || (product.reason ? product.reason : 'Data produk tidak valid')) : (warnings[0]?.code === 'expired_end_period' ? 'Periode sudah berakhir' : 'Varian belum diisi'),
                    badgeIcon: problems.length ? 'bi bi-x-circle' : 'bi bi-exclamation-triangle',
                    badgeClass: problems.length ? '' : 'is-warning',
                    detail: combinedDetail || product.reason || (detailLines.length ? '' : [product.promo_price != null ? `Harga Promo: ${product.promo_price}` : '', product.discount_percent != null ? `Diskon: ${product.discount_percent}%` : ''].filter(Boolean).join(' | ')),
                    detailLines,
                    sections,
                    solution: sections.length ? '' : (combinedSolution || error.guidance || 'Perbaiki data produk melalui Detail Input sebelum mencetak kembali.'),
                });
            });
            if (!items.length && error.message) items.push({ detail: error.message, solution: error.guidance || '' });
            const sourceSummary = error.summary || {};
            const summary = sourceSummary.selected != null || sourceSummary.valid != null || sourceSummary.invalid != null
                ? {
                    'Total produk': { value: sourceSummary.selected ?? modalProducts.length, icon: 'bi bi-box' },
                    'Data sesuai': { value: sourceSummary.valid ?? 0, className: 'is-valid', icon: 'bi bi-check-circle' },
                    'Perlu diperbaiki': { value: sourceSummary.invalid ?? 0, className: 'is-invalid', icon: 'bi bi-x-circle' },
                }
                : undefined;
            showPrintNotice({
                type: 'danger', variant: 'rejection', icon: 'bi bi-x-circle', title: 'Pencetakan tidak dapat dilanjutkan',
                description: 'Perbaiki data produk sebelum mencetak.', summary, items,
            });
        }

        function showPrintTechnicalError(message) {
            endPrintLoading();
            showPrintNotice({ type: 'danger', variant: 'technical', icon: 'bi bi-file-earmark-x', title: 'Pencetakan gagal',
                description: message || 'Terjadi gangguan saat membuat PDF.',
                items: [{ detail: '', solution: 'Silakan coba mencetak kembali dalam beberapa saat.' }] });
        }

        function showPrintConnectionError() {
            endPrintLoading();
            showPrintNotice({ type: 'warning', variant: 'connection', icon: 'bi bi-wifi-off', title: 'Koneksi terganggu',
                description: 'Tidak dapat terhubung ke server pencetakan.',
                items: [{ detail: '', solution: 'Periksa koneksi jaringan, lalu coba mencetak kembali.' }] });
        }

        function showPrintSuccessToast() {
            printSuccessToast.querySelector('span').textContent = 'PDF berhasil dibuat';
            printSuccessToast.style.display = 'flex';
            clearTimeout(printSuccessToast._timer);
            printSuccessToast._timer = setTimeout(() => { printSuccessToast.style.display = 'none'; }, 4000);
        }

        function tampilkanErrorCetak(message, detailed = false) {
            showPrintRejection(message);
        }

        function sembunyikanErrorDiskonCetak() {
            if (templateToast.classList.contains('print-discount-error')) {
                templateToast.style.display = 'none';
            }
        }
        document.getElementById('modalCetak').addEventListener('hidden.bs.modal', sembunyikanErrorDiskonCetak);

        const printLoadingProgress = document.getElementById('printLoadingProgress');
        let printInProgress = false;
        let printProgressTimer = null;
        let printProgressValue = 0;

        function setPrintProgress(value) {
            printProgressValue = Math.max(0, Math.min(100, value));
            printLoadingProgress.style.width = `${printProgressValue}%`;
        }

        function stopPrintProgress() {
            if (printProgressTimer !== null) {
                clearTimeout(printProgressTimer);
                printProgressTimer = null;
            }
        }

        function schedulePrintProgress() {
            stopPrintProgress();
            if (!printInProgress || printProgressValue >= 99) return;
            printProgressTimer = setTimeout(() => {
                printProgressTimer = null;
                if (!printInProgress) return;
                const value = printProgressValue;
                const rate = value < 40 ? .012 : value < 70 ? .008 : value < 85 ? .005 : value < 95 ? .0025 : .001;
                setPrintProgress(Math.min(99, value + Math.max(.04, (99 - value) * rate)));
                schedulePrintProgress();
            }, 240);
        }

        function beginPrintLoading() {
            printInProgress = true;
            printLoadingOverlay.classList.add('is-printing');
            printLoadingOverlay.style.display = 'flex';
            setPrintProgress(0);
            schedulePrintProgress();
            printLoadingOverlay.focus({ preventScroll: true });
        }

        function endPrintLoading(success = false) {
            stopPrintProgress();
            if (success) setPrintProgress(100);
            printInProgress = false;
            printLoadingOverlay.classList.remove('is-printing');
            printLoadingOverlay.style.display = 'none';
            setPrintProgress(0);
        }

        async function beginStandalonePrintLoading() {
            if (modalCetakElement.classList.contains('show')) {
                await new Promise(resolve => {
                    modalCetakElement.addEventListener('hidden.bs.modal', resolve, { once: true });
                    modalCetakInstance.hide();
                });
            }
            beginPrintLoading();
        }

        modalCetakElement.addEventListener('hide.bs.modal', event => {
            if (printInProgress) event.preventDefault();
        });
        document.addEventListener('keydown', event => {
            if (!printInProgress) return;
            event.preventDefault();
            event.stopPropagation();
        }, true);

        // Validasi di halaman ini agar error tidak ikut terbuka di target _blank.
        // Target tersebut tetap dipakai untuk hasil PDF yang berhasil dibuat.
        document.getElementById('formCetak').addEventListener('submit', async function (event) {
            event.preventDefault();
            if (printInProgress) return;
            sembunyikanErrorDiskonCetak();
            const sizes = [...this.querySelectorAll('input[name^="size["]')].map(input => input.value);
            if (sizes.some(size => !size)) {
                tampilkanErrorCetak('Pastikan produk sudah memilih ukuran template.');
                return;
            }
            const qtyInputs = [...this.querySelectorAll('input[type="number"]')];
            if (qtyInputs.some(input => !/^\d+$/.test(input.value) || Number(input.value) < 1)) {
                tampilkanErrorCetak('Qty Cetak harus berupa bilangan bulat positif.');
                return;
            }
            const submittedIds = [...this.querySelectorAll('input[name="tag_ids[]"]')].map(input => input.value);
            if (new Set(submittedIds).size !== submittedIds.length) {
                tampilkanErrorCetak('Ada produk yang tercetak lebih dari satu kali.');
                return;
            }
            const pairTopIds = [...this.querySelectorAll('input[name^="vegetable_pairs["][name$="][top_id]"]')].map(input => input.value);
            const pairBottomIds = [...this.querySelectorAll('input[name^="vegetable_pairs["][name$="][bottom_id]"]')].map(input => input.value);
            const pairIds = [...pairTopIds, ...pairBottomIds];
            if (new Set(pairIds).size !== pairIds.length || pairTopIds.length !== pairBottomIds.length) {
                tampilkanErrorCetak('Data pasangan Vegetable Tanggung tidak lengkap atau berulang.');
                return;
            }
            const uniqueSizes = [...new Set(sizes.filter(Boolean))];
            if (uniqueSizes.length > 1) {
                tampilkanErrorCetak('Tidak dapat mencetak beberapa ukuran template sekaligus. Silakan pilih produk dengan ukuran template yang sama.');
                return;
            }

            const printValidation = getPrintValidation();
            if (!printValidation.valid) {
                const reason = printValidation.reasons.length ? ` (${printValidation.reasons.join('; ')})` : '';
                tampilkanErrorCetak(`Data produk belum memenuhi syarat pencetakan${reason}`);
                return;
            }

            const invalidSmallTriangle = modalProducts.filter(product => product.size === 'segitiga_kecil' && !isValidSmallTriangleProduct(product));
            if (invalidSmallTriangle.length > 0) {
                const products = invalidSmallTriangle.map(product => `PLU: ${product.sku}\nProduk: ${product.name}`);
                tampilkanErrorCetak(['Segitiga Kecil membutuhkan diskon bulat 1% sampai 99% atau nominal promo positif.', ...products, 'Lengkapi diskon/promo atau pilih template lain sebelum mencetak.'].join('\n\n'), true);
                return;
            }

            const hasMpdf = sizes.some(size => ['mpdf', 'pricetag', 'a5', 'fresh', 'curah', 'segitiga', 'segitiga_kecil', 'vegetable_tgg'].includes(size));
            this.action = hasMpdf ? '<?= base_url('print-mpdf') ?>' : '<?= base_url('print-pdf') ?>';

            const printPayload = {
                import_id: this.querySelector('input[name="import_id"]')?.value
                    ? Number(this.querySelector('input[name="import_id"]').value)
                    : null,
                // Capture this from the final popup state before serializing products.
                expected_product_count: modalProducts.length,
                products: modalProducts.map(product => ({
                    id: Number(product.id),
                    size: product.size,
                    qty: Number(modalQty.get(product.id) || 1),
                    discount_mode: discountModeByProductId.get(String(product.id)) || 'auto',
                    allvar: allvarByProductId.get(String(product.id)) === true,
                })),
                vegetable_pairs: vegetablePairs.map(pair => ({
                    top_id: Number(pair.top.id),
                    bottom_id: Number(pair.bottom.id),
                    qty: Number(pair.qty),
                })),
            };

            const printRequest = () => fetch(this.action, {
                method: 'POST',
                body: JSON.stringify(printPayload),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json',
                },
            });

            const submitButton = this.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            await beginStandalonePrintLoading();
            try {
                let response = await printRequest();
                if (response.status === 409 && response.headers.get('Content-Type')?.includes('application/json')) {
                    const warning = await response.json().catch(() => null);
                    if (warning?.code === 'print_warning_confirmation_required' && warning.warning_confirmation?.token) {
                        endPrintLoading();
                        const shouldContinue = await showPrintNotice({
                            type: 'warning', icon: 'bi bi-exclamation-triangle',
                            title: 'Periksa kembali data produk',
                            description: 'Beberapa data perlu dikonfirmasi sebelum mencetak.',
                            summary: {
                                'Total produk': { value: printPayload.expected_product_count, icon: 'bi bi-box' },
                                'Perlu diperiksa': { value: new Set((warning.warnings || []).map(item => String(item.id ?? item.plu ?? item.name ?? ''))).size, className: 'is-warning', icon: 'bi bi-exclamation-triangle' },
                            },
                            items: (() => {
                                const groupedWarnings = new Map();
                                (warning.warnings || []).forEach(item => {
                                    const id = String(item.id ?? item.plu ?? item.name ?? groupedWarnings.size);
                                    const existing = groupedWarnings.get(id) || { item, warnings: [] };
                                    existing.warnings.push(item);
                                    groupedWarnings.set(id, existing);
                                });
                                return [...groupedWarnings.values()].map(group => {
                                    const first = group.item;
                                    const product = modalProducts.find(candidate => String(candidate.id) === String(first.id));
                                    const warningValues = [];
                                    const warningBadges = [];
                                    const warningSolutions = [];
                                    group.warnings.forEach(item => {
                                        const values = item.values && typeof item.values === 'object' ? item.values : {};
                                        warningBadges.push(item.code === 'expired_end_period' ? 'Periode sudah berakhir' : item.code === 'empty_variant' ? 'Varian belum diisi' : 'Perlu diperiksa');
                                        if (item.code === 'expired_end_period' && Object.prototype.hasOwnProperty.call(values, 'end_period')) warningValues.push({ label: 'Akhir periode', value: formatPrintDate(values.end_period), tone: 'warning' });
                                        if (item.code === 'empty_variant' && Object.prototype.hasOwnProperty.call(values, 'variant')) warningValues.push({ label: 'Varian', value: formatBlockingValue('variant', values.variant), tone: 'warning' });
                                        warningSolutions.push(item.code === 'expired_end_period' ? 'Periksa kembali tanggal akhir periode promo.' : item.code === 'empty_variant' ? 'Template ini menyediakan baris khusus untuk varian. Isi jika diperlukan.' : 'Periksa kembali data produk sebelum mencetak.');
                                    });
                                    return {
                                        name: first.name || product?.name || 'Produk',
                                        meta: [product?.sku ? `PLU ${product.sku}` : first.plu ? `PLU ${first.plu}` : '', product?.size ? templateLabel(product.size) : first.template ? templateLabel(first.template) : ''].filter(Boolean).join(' · '),
                                        sections: [{ tone: 'warning', title: 'Perlu diperiksa', badges: warningBadges, values: warningValues, solution: warningSolutions.filter((value, index, all) => all.indexOf(value) === index).join('\n') }],
                                    };
                                });
                            })(),
                            confirmable: true,
                            secondaryText: 'Kembali ke Preview',
                            restorePreviewOnConfirm: false,
                        });
                        if (!shouldContinue) return;
                        printPayload.warning_confirmation_token = warning.warning_confirmation.token;
                        await beginStandalonePrintLoading();
                        response = await printRequest();
                    }
                }
                if ([400, 415, 422, 503].includes(response.status) && response.headers.get('Content-Type')?.includes('application/json')) {
                    const error = await response.json().catch(() => null);
                    if (error) {
                        showPrintRejection(error);
                        return;
                    }
                    showPrintTechnicalError();
                    return;
                }
                const isPdfResult = /\/print-(pdf|mpdf)\/[a-f0-9]{32}(?:$|\?)/i.test(response.url);
                if (response.ok && isPdfResult) {
                    stopPrintProgress();
                    setPrintProgress(100);
                    window.open(response.url, '_blank');
                    endPrintLoading(true);
                    showPrintSuccessToast();
                } else {
                    showPrintTechnicalError();
                }
            } catch (error) {
                showPrintConnectionError();
            } finally {
                submitButton.disabled = false;
                if (printInProgress) endPrintLoading();
            }
        });
    </script>
    <?= view('partials/app_footer') ?>
</body>
</html>
