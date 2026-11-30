<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title) ?></title>
    <link href="<?= base_url('assets/vendor/bootstrap/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/admin-theme.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/admin-theme.css') ?>" rel="stylesheet">
</head>
<body class="mk-body">
<nav class="navbar navbar-expand-lg mk-topbar">
    <div class="container">
        <a class="navbar-brand" href="<?= base_url('dashboard') ?>"><img src="<?= base_url('assets/img/logo.png') ?>" alt="Manna Kampus" class="mk-logo-sm"></a>
        <div class="d-flex align-items-center gap-2">
            <div class="dropdown">
                <button class="btn mk-user-pill dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-person"></i>
                    <span>Halo, <strong><?= esc(session()->get('username')) ?></strong> <span class="text-muted">(<?= esc(session()->get('role')) ?>)</span></span>
                </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li><a class="dropdown-item mk-account-password" href="<?= base_url('profile/password') ?>"><i class="bi bi-key me-2 text-warning"></i>Ubah Password</a></li>
                    <li><a class="dropdown-item text-danger mk-account-logout" href="<?= base_url('logout') ?>"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>
<main class="container py-4">
    <div class="d-flex justify-content-between align-items-start mb-0">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>" class="text-decoration-none"><i class="bi bi-house-door text-warning"></i></a></li>
            <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= $mode === 'manual' ? 'Input Data Manual' : 'Import File Excel' ?></li>
        </ol>
    </nav>
    <?php if (session()->get('outlet_name') || session()->get('outlet_code')): ?><div class="mk-dashboard-outlet"><i class="bi bi-shop"></i><div><small>OUTLET AKTIF</small><strong><?= esc(session()->get('outlet_code') ?: session()->get('outlet_name')) ?></strong></div></div><?php endif; ?>
    </div>
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-0 mb-2" style="<?= session()->get('role') === 'user' ? 'margin-top:-25px;' : '' ?>">
        <div>
        <h2 class="mk-title mb-1">Data POP Price Tag</h2>
        <p class="mk-subtitle mb-0">Kelola data import dan input manual untuk pencetakan POP price tag.</p>
        </div>
        <a href="<?= base_url('dashboard') ?>" class="btn btn-primary btn-sm mk-icon-link" style="min-width:190px; justify-content:center;"><i class="bi bi-speedometer2"></i><span>Kembali ke Dashboard</span></a>
    </div>

    <div class="mk-mode-tabs <?= ! config('Feature')->enableExcelImport ? 'mk-mode-tabs-single' : '' ?> mb-3" role="tablist">
        <?php if (config('Feature')->enableExcelImport): ?><a class="mk-mode-tab mk-excel-tab <?= $mode === 'excel' ? 'active' : '' ?>" href="<?= base_url('import-history?mode=excel') ?>"><span class="mk-tab-icon mk-excel-tab-icon"><i class="bi bi-file-earmark-excel-fill"></i><i class="bi bi-plus-circle-fill mk-tab-plus"></i></span><span>Import File Excel</span></a><?php endif; ?>
        <a class="mk-mode-tab mk-manual-tab <?= $mode === 'manual' ? 'active' : '' ?>" href="<?= base_url('import-history?mode=manual') ?>"><span class="mk-tab-icon"><i class="bi bi-file-earmark-text"></i><i class="bi bi-plus-circle-fill mk-tab-plus"></i></span><span>Input Data Manual</span></a>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><?= nl2br(esc(session()->getFlashdata('error'))) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>

    <?php if ($mode === 'excel'): ?><section class="mk-template-banner mb-3">
        <div class="mk-template-icon"><i class="bi bi-file-earmark-excel"></i><span><i class="bi bi-download"></i></span></div>
        <div class="mk-template-copy"><h5>Gunakan Template Excel</h5><p>Pastikan format data sesuai dengan template yang telah disediakan untuk menghindari kesalahan import.</p></div>
        <a href="<?= base_url('templates/pricetag/Template%20POP%20Price%20Tag.xlsx') ?>" download="Template POP Price Tag.xlsx" class="btn mk-btn-primary"><i class="bi bi-download me-2"></i>Download Template Excel</a>
    </section><?php else: ?><section class="mk-template-banner mb-3"><div class="mk-template-icon mk-manual-banner-icon"><span class="mk-tab-icon"><i class="bi bi-file-earmark-text"></i><i class="bi bi-plus-circle-fill mk-tab-plus"></i></span></div><div class="mk-template-copy"><h5>Input Data Manual</h5><p>Buat nama file terlebih dahulu, kemudian isi data produk secara manual.</p></div></section><?php endif; ?>

    <?php if ($mode === 'excel'): ?><section class="mk-card p-3 p-lg-4 mb-3">
        <div class="row g-4 align-items-center">
            <div class="col-lg-<?= session()->get('role') === 'user' ? '7' : '6' ?> border-lg-end">
                <form action="<?= base_url('pricetag/import') ?>" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="return_to" value="import-history">
                    <?php if (session()->get('role') === 'user'): ?>
                    <div class="d-flex flex-wrap flex-lg-nowrap gap-2 align-items-end">
                        <div class="flex-grow-1" style="min-width:0;">
                            <label for="file_excel" class="form-label">Pilih File Excel</label>
                            <input id="file_excel" type="file" name="file_excel" class="form-control" accept=".xlsx,.xls" required>
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-success text-nowrap"><i class="bi bi-upload me-1"></i>Import Excel</button>
                        </div>
                    </div>
                    <?php else: ?>
                    <label for="file_excel" class="form-label">Pilih File Excel</label>
                    <input id="file_excel" type="file" name="file_excel" class="form-control" accept=".xlsx,.xls" required>
                    <div class="form-text mt-2">Format file harus .xlsx. Pastikan data sesuai dengan template.</div>
                    <div class="row g-2 mt-2 align-items-end">
                        <?php if (session()->get('role') === 'super_admin'): ?>
                            <div class="col">
                            <label class="form-label">Outlet Tujuan Import File</label>
                            <select name="outlet_id" class="form-select" required>
                                <option value="">Pilih Outlet Tujuan Import File</option>
                                <?php foreach ($activeOutlets as $outlet): ?>
                                    <option value="<?= (int) $outlet['id'] ?>"><?= esc($outlet['code'] . ' - ' . $outlet['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            </div>
                        <?php endif; ?>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-success text-nowrap"><i class="bi bi-upload me-1"></i>Import Excel</button>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if (session()->get('role') === 'user'): ?><div class="form-text mt-2">Format file harus .xlsx. Pastikan data sesuai dengan template.</div><?php endif; ?>
                </form>
            </div>
            <?php if ($mode === 'excel'): ?><div class="col-lg-<?= session()->get('role') === 'user' ? '5' : '6' ?>">
                <form method="get" action="<?= base_url('import-history') ?>">
                    <input type="hidden" name="mode" value="<?= esc($mode) ?>">
                    <div class="row g-2 align-items-end justify-content-lg-end">
                        <?php if (session()->get('role') === 'super_admin'): ?>
                            <div class="col-md-4"><label class="form-label">Outlet</label><select name="outlet_id" class="form-select" aria-label="Filter outlet"><option value="">Semua Outlet</option><?php foreach ($outlets as $outlet): ?><option value="<?= (int) $outlet['id'] ?>" <?= (string) $filters['outlet_id'] === (string) $outlet['id'] ? 'selected' : '' ?>><?= esc($outlet['code']) ?></option><?php endforeach; ?></select></div>
                        <?php endif; ?>
                        <div class="col"><select name="month" class="form-select" aria-label="Filter bulan"><option value="">Semua Bulan</option><?php foreach ([1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'] as $number=>$monthName): ?><option value="<?= $number ?>" <?= (string) $filters['month'] === (string) $number ? 'selected' : '' ?>><?= $monthName ?></option><?php endforeach; ?></select></div>
                        <div class="col"><select name="year" class="form-select" aria-label="Filter tahun"><option value="">Semua Tahun</option><?php foreach ($years as $year): ?><option value="<?= esc($year) ?>" <?= (string) $filters['year'] === (string) $year ? 'selected' : '' ?>><?= esc($year) ?></option><?php endforeach; ?></select></div>
                        <div class="col-auto d-flex gap-2"><button class="btn btn-warning"><i class="bi bi-search"></i> Filter</button><a class="btn btn-outline-secondary" href="<?= base_url('import-history?mode=' . $mode) ?>">Reset</a></div>
                    </div>
                </form>
            </div><?php endif; ?>
        </div>
    </section><?php else: ?><section class="mk-card p-3 p-lg-4 mb-3"><h5 class="mk-history-title mb-3">Tambah Data Manual</h5><form method="post" action="<?= base_url('import-history/manual/create') ?>" class="row g-3 align-items-end"><div class="col-lg-5"><label class="form-label">Nama File <span class="text-danger">*</span></label><input type="text" name="file_name" class="form-control" placeholder="Masukkan nama file" required></div><?php if (session()->get('role') === 'super_admin'): ?><div class="col-lg-4"><label class="form-label">Outlet <span class="text-danger">*</span></label><select name="outlet_id" class="form-select" required><option value="">Pilih Outlet</option><?php foreach ($activeOutlets as $outlet): ?><option value="<?= (int) $outlet['id'] ?>"><?= esc($outlet['code'] . ' - ' . $outlet['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?><div class="col-auto"><button class="btn mk-btn-primary" type="submit"><i class="bi bi-plus-lg me-1"></i>Buat Data Manual</button></div></form></section><?php endif; ?>

    <?php if ($mode === 'manual'): ?><section class="mk-card p-3 p-lg-4 mb-3"><form method="get" action="<?= base_url('import-history') ?>"><input type="hidden" name="mode" value="manual"><div class="row g-3 align-items-end"><?php if (session()->get('role') === 'super_admin'): ?><div class="col-md-3"><label class="form-label">Outlet</label><select name="outlet_id" class="form-select"><option value="">Semua Outlet</option><?php foreach ($outlets as $outlet): ?><option value="<?= (int) $outlet['id'] ?>" <?= (string) $filters['outlet_id'] === (string) $outlet['id'] ? 'selected' : '' ?>><?= esc($outlet['code']) ?></option><?php endforeach; ?></select></div><?php endif; ?><div class="col-md-3"><label class="form-label">Bulan</label><select name="month" class="form-select"><option value="">Semua Bulan</option><?php foreach ([1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'] as $number=>$monthName): ?><option value="<?= $number ?>" <?= (string) $filters['month'] === (string) $number ? 'selected' : '' ?>><?= $monthName ?></option><?php endforeach; ?></select></div><div class="col-md-3"><label class="form-label">Tahun</label><select name="year" class="form-select"><option value="">Semua Tahun</option><?php foreach ($years as $year): ?><option value="<?= esc($year) ?>" <?= (string) $filters['year'] === (string) $year ? 'selected' : '' ?>><?= esc($year) ?></option><?php endforeach; ?></select></div><div class="col-md-auto d-flex gap-2"><button class="btn btn-warning"><i class="bi bi-search me-1"></i>Filter</button><a class="btn btn-outline-secondary" href="<?= base_url('import-history?mode=manual') ?>"><i class="bi bi-arrow-clockwise me-1"></i>Reset</a></div></div></form></section><?php endif; ?>

    <section id="history-table-header" class="mk-card p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mk-history-title mb-0"><i class="bi bi-clock-history"></i><?= $mode === 'manual' ? 'History Input Manual' : 'History Import File Excel' ?></h5>
            <div class="d-flex align-items-center gap-2"><button type="button" id="deleteSelectedHistory" class="btn btn-danger btn-sm" disabled><i class="bi bi-trash me-1"></i>Hapus</button><span class="mk-data-total"><i class="bi bi-info-circle"></i>Total Data: <?= (int) $historyTotal ?></span></div>
        </div>
        <div class="table-responsive"><table id="historyTable" class="table table-hover align-middle mb-0">
            <thead class="table-dark"><tr><th style="width:70px;"><div class="d-flex align-items-center gap-1"><input type="checkbox" id="historyCheckAll" class="form-check-input mt-0"><label for="historyCheckAll" class="mb-0 text-white user-select-none" style="cursor:pointer;">All</label></div></th><th>No</th><th>Nama File</th><?php if (session()->get('role') === 'super_admin'): ?><th>Outlet</th><?php endif; ?><th>Tanggal</th><th>Waktu</th><th><?= $mode === 'manual' ? 'Dibuat Oleh' : 'Diimpor Oleh' ?></th><?php if ($mode === 'excel'): ?><th>Status</th><?php endif; ?><th>Aksi</th></tr></thead>
            <tbody>
            <?php if (empty($history)): ?><tr><td colspan="<?= (session()->get('role') === 'super_admin' ? 8 : 7) + ($mode === 'excel' ? 1 : 0) ?>" class="text-center text-muted py-4">Belum ada riwayat <?= $mode === 'manual' ? 'input manual' : 'import file' ?>.</td></tr>
            <?php else: foreach ($history as $index => $item):
                $importedAt = new DateTimeImmutable($item['imported_at'], new DateTimeZone('UTC'));
                $importedAt = $importedAt->setTimezone(new DateTimeZone('Asia/Jakarta'));
            ?>
                <tr><td><input type="checkbox" class="form-check-input history-row-check" value="<?= (int) $item['id'] ?>"></td><td><?= (($page - 1) * $perPage) + $index + 1 ?></td><td><?= esc($item['file_name']) ?></td><?php if (session()->get('role') === 'super_admin'): ?><td><span class="badge text-bg-light border"><?= esc($item['outlet_code']) ?></span></td><?php endif; ?><td><?= $importedAt->format('d M Y') ?></td><td><?= $importedAt->format('H:i:s') ?></td><td><?= esc($item['username']) ?></td><?php if ($mode === 'excel'): ?><td><span class="mk-import-status"><i class="bi bi-check-circle-fill"></i>Berhasil</span></td><?php endif; ?><td class="align-middle"><div class="d-flex gap-1"><?php if ($mode === 'manual'): ?><a class="btn mk-btn-primary btn-sm text-nowrap" title="Isi data manual" href="<?= base_url('import-history/manual/' . (int) $item['id']) ?>"><i class="bi bi-pencil me-1"></i>Isi Data</a><?php endif; ?><a class="btn btn-primary btn-sm" title="Lihat data" href="<?= base_url('pricetag?import=' . (int) $item['id']) ?>"><i class="bi bi-eye"></i></a><form method="post" action="<?= base_url('import-history/delete/' . (int) $item['id']) ?>" onsubmit="return confirm('Hapus data ini beserta seluruh produk di dalamnya?');"><button type="submit" class="btn btn-danger btn-sm" title="Hapus data"><i class="bi bi-trash"></i></button></form></div></td></tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table></div>
        <?= view('partials/pagination', ['total' => $historyTotal, 'page' => $page, 'perPage' => $perPage, 'totalPages' => $totalPages, 'baseUrl' => 'import-history', 'params' => array_merge($filters, ['mode' => $mode]), 'anchor' => 'history-table-header']) ?>
    </section>
</main>
<script src="<?= base_url('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<script>
    const historyCheckAll = document.getElementById('historyCheckAll');
    const historyChecks = () => [...document.querySelectorAll('.history-row-check')];
    historyCheckAll?.addEventListener('change', () => historyChecks().forEach(check => check.checked = historyCheckAll.checked));
    document.getElementById('historyTable')?.addEventListener('change', event => {
        if (!event.target.classList.contains('history-row-check')) return;
        const checks = historyChecks();
        historyCheckAll.checked = checks.length > 0 && checks.every(check => check.checked);
        historyCheckAll.indeterminate = checks.some(check => check.checked) && !historyCheckAll.checked;
        document.getElementById('deleteSelectedHistory').disabled = !checks.some(check => check.checked);
    });
    historyCheckAll?.addEventListener('change', () => {
        document.getElementById('deleteSelectedHistory').disabled = !historyChecks().some(check => check.checked);
    });
    document.getElementById('deleteSelectedHistory')?.addEventListener('click', () => {
        const selected = historyChecks().filter(check => check.checked);
        if (!selected.length || !confirm('Hapus data history yang dipilih beserta produk terkait?')) return;
        const form = document.createElement('form');
        form.method = 'post';
        form.action = '<?= base_url('import-history/delete-selected') ?>';
        selected.forEach(check => {
            const input = document.createElement('input');
            input.type = 'hidden'; input.name = 'history_ids[]'; input.value = check.value;
            form.appendChild(input);
        });
        document.body.appendChild(form);
        form.submit();
    });
</script>
    <?= view('partials/app_footer') ?>
</body>
</html>
