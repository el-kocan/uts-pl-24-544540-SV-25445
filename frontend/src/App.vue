<template>
  <div id="app">
    <!-- Login View -->
    <div v-if="!isLoggedIn" class="auth-shell">
      <div class="auth-panel">
        <div class="auth-brand">
          <div class="brand-mark" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M10 2v7.31" />
              <path d="M14 9.3V1.99" />
              <path d="M8.5 2h7" />
              <path d="M14 9.3a6.5 6.5 0 1 1-4 0" />
              <path d="M5.52 16h12.96" />
            </svg>
          </div>
          <div>
            <h1 class="auth-title">Lab Inventory</h1>
            <p class="auth-subtitle">Sistem Inventaris Alat Laboratorium</p>
          </div>
        </div>

        <form @submit.prevent="handleLogin" class="auth-form">
          <div class="field">
            <label for="email">Email</label>
            <input
              id="email"
              v-model="loginForm.email"
              type="email"
              placeholder="admin@ugm.ac.id"
              required
              :disabled="loginLoading"
            />
          </div>

          <div class="field">
            <label for="password">Password</label>
            <input
              id="password"
              v-model="loginForm.password"
              type="password"
              placeholder="Masukkan kata sandi"
              required
              :disabled="loginLoading"
            />
          </div>

          <div v-if="loginError" class="banner banner-error" role="alert">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="12" cy="12" r="10" />
              <line x1="12" y1="8" x2="12" y2="12" />
              <line x1="12" y1="16" x2="12.01" y2="16" />
            </svg>
            <span>{{ loginError }}</span>
          </div>

          <button type="submit" class="btn btn-primary btn-full" :disabled="loginLoading">
            <span v-if="loginLoading" class="spinner" aria-hidden="true"></span>
            <span>{{ loginLoading ? 'Memverifikasi...' : 'Masuk ke Dashboard' }}</span>
          </button>
        </form>
      </div>
    </div>

    <!-- Authenticated Application Shell -->
    <div v-else class="app-shell">
      <div class="workspace-frame">
        <!-- Top Navigation Bar -->
        <header class="topbar">
          <div class="topbar-brand">
            <div class="brand-mark" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10 2v7.31" />
                <path d="M14 9.3V1.99" />
                <path d="M8.5 2h7" />
                <path d="M14 9.3a6.5 6.5 0 1 1-4 0" />
                <path d="M5.52 16h12.96" />
              </svg>
            </div>
            <span class="brand-name">labinventory</span>
          </div>

          <nav class="nav-pills" aria-label="Navigasi utama">
            <button
              type="button"
              :class="['nav-pill', activeTab === 'equipments' ? 'is-active' : '']"
              @click="activeTab = 'equipments'"
            >
              Peralatan
            </button>
            <button
              type="button"
              :class="['nav-pill', activeTab === 'borrowings' ? 'is-active' : '']"
              @click="switchToBorrowings"
            >
              <span>Peminjaman</span>
              <span v-if="activeBorrowingsCount > 0" class="pill-count">{{ activeBorrowingsCount }}</span>
            </button>
          </nav>

          <div class="topbar-actions">
            <span class="user-chip">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                <circle cx="12" cy="7" r="4" />
              </svg>
              <span>Admin Lab</span>
            </span>
            <button
              type="button"
              @click="handleLogout"
              class="btn btn-surface btn-sm"
              :disabled="logoutLoading"
              title="Keluar dari sesi"
            >
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                <polyline points="16 17 21 12 16 7" />
                <line x1="21" y1="12" x2="9" y2="12" />
              </svg>
              <span>{{ logoutLoading ? 'Keluar...' : 'Logout' }}</span>
            </button>
          </div>
        </header>

        <!-- Global Feedback Banner -->
        <div
          v-if="alertMessage"
          :class="['banner', alertType === 'success' ? 'banner-success' : 'banner-error']"
          role="status"
        >
          <svg v-if="alertType === 'success'" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="20 6 9 17 4 12" />
          </svg>
          <svg v-else width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10" />
            <line x1="12" y1="8" x2="12" y2="12" />
            <line x1="12" y1="16" x2="12.01" y2="16" />
          </svg>
          <span>{{ alertMessage }}</span>
        </div>

        <!-- EQUIPMENTS TAB -->
        <template v-if="activeTab === 'equipments'">
          <div class="page-head">
            <div class="page-head-left">
              <h2 class="page-title">Overview Inventaris</h2>
              <span class="date-chip">{{ todayLabel }}</span>
            </div>
            <button type="button" @click="openAddModal" class="btn btn-primary">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19" />
                <line x1="5" y1="12" x2="19" y2="12" />
              </svg>
              <span>Tambah Alat</span>
            </button>
          </div>

          <div class="bento-grid">
            <!-- Left Primary Column -->
            <div class="bento-main">
              <!-- KPI Row -->
              <div class="kpi-row">
                <div class="kpi-card kpi-card-accent">
                  <div class="kpi-top">
                    <div class="kpi-icon kpi-icon-light" aria-hidden="true">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" />
                        <polyline points="3.27 6.96 12 12.01 20.73 6.96" />
                        <line x1="12" y1="22.08" x2="12" y2="12" />
                      </svg>
                    </div>
                    <span class="kpi-badge kpi-badge-light">Inventaris</span>
                  </div>
                  <div class="kpi-label">Total Jenis Alat</div>
                  <div class="kpi-bottom">
                    <span class="kpi-value">{{ equipments.length }}</span>
                    <div class="mini-bars mini-bars-light" aria-hidden="true">
                      <span class="is-on"></span>
                      <span class="is-on"></span>
                      <span></span>
                    </div>
                  </div>
                </div>

                <div class="kpi-card">
                  <div class="kpi-top">
                    <div class="kpi-icon" aria-hidden="true">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                        <polyline points="22 4 12 14.01 9 11.01" />
                      </svg>
                    </div>
                    <span class="kpi-badge">{{ goodPercentage }}%</span>
                  </div>
                  <div class="kpi-label">Kondisi Baik</div>
                  <div class="kpi-bottom">
                    <span class="kpi-value">{{ countByCondition('baik') }}</span>
                    <div class="mini-bars" aria-hidden="true">
                      <span class="is-on"></span>
                      <span class="is-on"></span>
                      <span></span>
                    </div>
                  </div>
                </div>

                <div class="kpi-card">
                  <div class="kpi-top">
                    <div class="kpi-icon" aria-hidden="true">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                        <line x1="12" y1="9" x2="12" y2="13" />
                        <line x1="12" y1="17" x2="12.01" y2="17" />
                      </svg>
                    </div>
                    <span class="kpi-badge">{{ attentionCount }} unit</span>
                  </div>
                  <div class="kpi-label">Perlu Perbaikan</div>
                  <div class="kpi-bottom">
                    <span class="kpi-value">{{ attentionCount }}</span>
                    <div class="mini-bars" aria-hidden="true">
                      <span class="is-on"></span>
                      <span></span>
                      <span></span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Equipments Data Table Card -->
              <section class="surface-card table-section">
                <div class="surface-head">
                  <div>
                    <h3 class="surface-title">Daftar Peralatan</h3>
                    <p class="surface-meta">{{ filteredEquipments.length }} dari {{ equipments.length }} alat ditampilkan</p>
                  </div>

                  <div class="table-controls">
                    <div class="filter-group" role="group" aria-label="Filter kondisi alat">
                      <button
                        v-for="opt in conditionFilters"
                        :key="opt.value"
                        type="button"
                        :class="['filter-chip', conditionFilter === opt.value ? 'is-active' : '']"
                        @click="conditionFilter = opt.value"
                      >
                        {{ opt.label }}
                      </button>
                    </div>

                    <div class="search-box">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8" />
                        <line x1="21" y1="21" x2="16.65" y2="16.65" />
                      </svg>
                      <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari nama, kategori, SN..."
                        aria-label="Cari peralatan"
                      />
                    </div>
                  </div>
                </div>

                <div v-if="tableLoading" class="state-box">
                  <div class="spinner-dark" aria-hidden="true"></div>
                  <p>Memuat daftar peralatan...</p>
                </div>

                <div v-else-if="filteredEquipments.length === 0" class="state-box">
                  <p class="state-title">Tidak ada peralatan yang sesuai</p>
                  <p class="state-desc">Ubah kata kunci pencarian atau tambahkan inventaris alat baru.</p>
                  <button type="button" @click="openAddModal" class="btn btn-primary btn-sm">
                    Tambah Alat Pertama
                  </button>
                </div>

                <div v-else class="table-scroll">
                  <table class="data-table">
                    <thead>
                      <tr>
                        <th>#</th>
                        <th>Nama Alat</th>
                        <th>Kategori</th>
                        <th>Serial Number</th>
                        <th>Kondisi</th>
                        <th class="col-num">Qty</th>
                        <th class="col-actions">Aksi</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(eq, index) in filteredEquipments" :key="eq.id">
                        <td class="cell-muted cell-num">{{ index + 1 }}</td>
                        <td class="cell-strong">{{ eq.name }}</td>
                        <td>
                          <span class="tag-neutral">{{ eq.category }}</span>
                        </td>
                        <td class="cell-mono">{{ eq.serial_number }}</td>
                        <td>
                          <span :class="['status-pill', conditionBadge(eq.condition)]">
                            <span class="status-dot" aria-hidden="true"></span>
                            <span>{{ conditionLabel(eq.condition) }}</span>
                          </span>
                        </td>
                        <td class="col-num cell-strong">{{ eq.quantity }}</td>
                        <td class="col-actions">
                          <div class="row-actions">
                            <button
                              type="button"
                              @click="openEditModal(eq)"
                              class="icon-btn"
                              title="Edit peralatan"
                              aria-label="Edit peralatan"
                            >
                              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" />
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z" />
                              </svg>
                            </button>
                            <button
                              type="button"
                              @click="confirmDelete(eq)"
                              class="icon-btn icon-btn-danger"
                              title="Hapus peralatan"
                              aria-label="Hapus peralatan"
                            >
                              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="3 6 5 6 21 6" />
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                              </svg>
                            </button>
                          </div>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </section>
            </div>

            <!-- Right Summary Column -->
            <aside class="bento-side">
              <!-- Condition Distribution Card -->
              <section class="surface-card side-card">
                <div class="side-card-head">
                  <h3 class="surface-title">Proporsi Kondisi</h3>
                  <span class="side-stat">{{ goodPercentage }}%</span>
                </div>

                <div class="segments-labels">
                  <div class="seg-item">
                    <span class="seg-pct">{{ conditionShare('baik') }}%</span>
                    <span class="seg-name">Baik</span>
                  </div>
                  <div class="seg-item">
                    <span class="seg-pct">{{ conditionShare('rusak_ringan') }}%</span>
                    <span class="seg-name">Ringan</span>
                  </div>
                  <div class="seg-item">
                    <span class="seg-pct">{{ conditionShare('rusak_berat') }}%</span>
                    <span class="seg-name">Berat</span>
                  </div>
                </div>

                <div class="segments-track" aria-label="Grafik proporsi kondisi alat">
                  <div
                    class="seg-bar seg-baik"
                    :style="{ flexGrow: Math.max(countByCondition('baik'), 0.4) }"
                  ></div>
                  <div
                    class="seg-bar seg-ringan"
                    :style="{ flexGrow: Math.max(countByCondition('rusak_ringan'), 0.25) }"
                  ></div>
                  <div
                    class="seg-bar seg-berat"
                    :style="{ flexGrow: Math.max(countByCondition('rusak_berat'), 0.2) }"
                  ></div>
                </div>
              </section>

              <!-- Dark Contrast Panel: Active Borrowings -->
              <section class="dark-panel">
                <div class="dark-panel-head">
                  <h3 class="dark-panel-title">Peminjaman Aktif</h3>
                  <span class="dark-count-pill">{{ activeBorrowingsCount }}</span>
                </div>

                <div v-if="activeBorrowings.length === 0" class="dark-empty">
                  <p>Tidak ada alat yang sedang dipinjam saat ini.</p>
                </div>

                <ul v-else class="dark-list">
                  <li v-for="item in activeBorrowings.slice(0, 4)" :key="item.id" class="dark-list-item">
                    <div class="dark-item-text">
                      <span class="dark-item-name">{{ item.equipment?.name || ('Alat #' + item.equipment_id) }}</span>
                      <span class="dark-item-sub">{{ item.borrower_name }} &middot; {{ item.quantity }} unit</span>
                    </div>
                    <span class="dark-check-dot" title="Sedang dipinjam" aria-hidden="true"></span>
                  </li>
                </ul>

                <button type="button" @click="switchToBorrowings" class="dark-panel-link">
                  <span>Kelola peminjaman</span>
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="5" y1="12" x2="19" y2="12" />
                    <polyline points="12 5 19 12 12 19" />
                  </svg>
                </button>
              </section>

              <!-- Bottom Side Metric Card -->
              <section class="surface-card side-card">
                <div class="side-card-head">
                  <span class="kpi-label">Total Unit Stok</span>
                  <span class="kpi-badge kpi-badge-accent">{{ totalUnits }} unit</span>
                </div>
                <div class="total-units-value">{{ totalUnits }}</div>
              </section>
            </aside>
          </div>
        </template>

        <!-- BORROWINGS TAB -->
        <template v-else>
          <div class="page-head">
            <div class="page-head-left">
              <h2 class="page-title">Peminjaman Alat</h2>
              <span class="date-chip">Maks. 3 aktif per peminjam</span>
            </div>
            <div class="page-head-actions">
              <button type="button" @click="loadBorrowings" class="btn btn-surface">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <polyline points="23 4 23 10 17 10" />
                  <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10" />
                </svg>
                <span>Refresh</span>
              </button>
              <button type="button" @click="openBorrowModal" class="btn btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <line x1="12" y1="5" x2="12" y2="19" />
                  <line x1="5" y1="12" x2="19" y2="12" />
                </svg>
                <span>Catat Peminjaman</span>
              </button>
            </div>
          </div>

          <section class="surface-card table-section">
            <div class="surface-head">
              <div>
                <h3 class="surface-title">Riwayat &amp; Peminjaman Aktif</h3>
                <p class="surface-meta">{{ activeBorrowingsCount }} peminjaman aktif dari {{ borrowings.length }} total catatan</p>
              </div>
            </div>

            <div v-if="borrowingsLoading" class="state-box">
              <div class="spinner-dark" aria-hidden="true"></div>
              <p>Memuat data peminjaman...</p>
            </div>

            <div v-else-if="borrowings.length === 0" class="state-box">
              <p class="state-title">Belum ada transaksi peminjaman</p>
              <p class="state-desc">Catat peminjaman alat untuk mulai melacak pemakaian laboratorium.</p>
              <button type="button" @click="openBorrowModal" class="btn btn-primary btn-sm">
                Catat Peminjaman Pertama
              </button>
            </div>

            <div v-else class="table-scroll">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Nama Alat</th>
                    <th>Peminjam</th>
                    <th>NIM / NIP</th>
                    <th class="col-num">Qty</th>
                    <th>Status</th>
                    <th class="col-actions">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(b, idx) in borrowings" :key="b.id">
                    <td class="cell-muted cell-num">{{ idx + 1 }}</td>
                    <td class="cell-strong">{{ b.equipment?.name || ('Alat #' + b.equipment_id) }}</td>
                    <td>{{ b.borrower_name }}</td>
                    <td class="cell-mono">{{ b.borrower_identifier }}</td>
                    <td class="col-num cell-strong">{{ b.quantity }}</td>
                    <td>
                      <span :class="['status-pill', b.status === 'borrowed' ? 'badge-warning' : 'badge-success']">
                        <span class="status-dot" aria-hidden="true"></span>
                        <span>{{ b.status === 'borrowed' ? 'Dipinjam' : 'Dikembalikan' }}</span>
                      </span>
                    </td>
                    <td class="col-actions">
                      <button
                        v-if="b.status === 'borrowed'"
                        type="button"
                        @click="handleReturn(b)"
                        class="btn btn-surface btn-sm"
                        :disabled="returningId === b.id"
                      >
                        {{ returningId === b.id ? 'Memproses...' : 'Kembalikan' }}
                      </button>
                      <span v-else class="cell-muted">Selesai</span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </section>
        </template>
      </div>
    </div>

    <!-- Modal Add / Edit Equipment -->
    <div v-if="showModal" class="modal-backdrop" @click.self="closeModal">
      <div class="modal-dialog" role="dialog" aria-modal="true" :aria-label="editingEquipment ? 'Edit Peralatan' : 'Tambah Peralatan Baru'">
        <div class="modal-head">
          <h3>{{ editingEquipment ? 'Edit Peralatan' : 'Tambah Peralatan Baru' }}</h3>
          <button type="button" @click="closeModal" class="icon-btn" aria-label="Tutup dialog">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <line x1="18" y1="6" x2="6" y2="18" />
              <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
          </button>
        </div>

        <form @submit.prevent="handleSubmit" class="modal-body">
          <div class="field-grid">
            <div class="field">
              <label for="eq-name">Nama Alat *</label>
              <input id="eq-name" v-model="equipmentForm.name" type="text" placeholder="Nama alat laboratorium" required />
              <span v-if="formErrors.name" class="field-err">{{ formErrors.name[0] }}</span>
            </div>
            <div class="field">
              <label for="eq-cat">Kategori *</label>
              <input id="eq-cat" v-model="equipmentForm.category" type="text" placeholder="Optik, Elektronik, dll." required />
              <span v-if="formErrors.category" class="field-err">{{ formErrors.category[0] }}</span>
            </div>
          </div>

          <div class="field-grid">
            <div class="field">
              <label for="eq-sn">Serial Number *</label>
              <input id="eq-sn" v-model="equipmentForm.serial_number" type="text" placeholder="SN-XXXXX-2024" required />
              <span v-if="formErrors.serial_number" class="field-err">{{ formErrors.serial_number[0] }}</span>
            </div>
            <div class="field">
              <label for="eq-qty">Jumlah *</label>
              <input id="eq-qty" v-model.number="equipmentForm.quantity" type="number" min="0" placeholder="1" required />
              <span v-if="formErrors.quantity" class="field-err">{{ formErrors.quantity[0] }}</span>
            </div>
          </div>

          <div class="field">
            <label for="eq-cond">Kondisi *</label>
            <select id="eq-cond" v-model="equipmentForm.condition" required>
              <option value="">-- Pilih Kondisi --</option>
              <option value="baik">Baik</option>
              <option value="rusak_ringan">Rusak Ringan</option>
              <option value="rusak_berat">Rusak Berat</option>
            </select>
            <span v-if="formErrors.condition" class="field-err">{{ formErrors.condition[0] }}</span>
          </div>

          <div v-if="submitError" class="banner banner-error">{{ submitError }}</div>

          <div class="modal-foot">
            <button type="button" @click="closeModal" class="btn btn-surface">Batal</button>
            <button type="submit" class="btn btn-primary" :disabled="submitLoading">
              <span v-if="submitLoading" class="spinner" aria-hidden="true"></span>
              <span>{{ submitLoading ? 'Menyimpan...' : (editingEquipment ? 'Simpan Perubahan' : 'Tambah Alat') }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Confirm Delete Modal -->
    <div v-if="showDeleteModal" class="modal-backdrop" @click.self="showDeleteModal = false">
      <div class="modal-dialog modal-sm" role="dialog" aria-modal="true" aria-label="Konfirmasi Hapus">
        <div class="modal-head">
          <h3>Konfirmasi Hapus</h3>
          <button type="button" @click="showDeleteModal = false" class="icon-btn" aria-label="Tutup dialog">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <line x1="18" y1="6" x2="6" y2="18" />
              <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
          </button>
        </div>

        <div class="delete-msg">
          <p>Hapus peralatan <strong>{{ deletingEquipment?.name }}</strong> dari inventaris?</p>
          <p class="cell-muted">Tindakan ini tidak dapat dibatalkan.</p>
        </div>

        <div class="modal-foot">
          <button type="button" @click="showDeleteModal = false" class="btn btn-surface">Batal</button>
          <button type="button" @click="handleDelete" class="btn btn-danger" :disabled="deleteLoading">
            {{ deleteLoading ? 'Menghapus...' : 'Ya, Hapus' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Catat Peminjaman -->
    <div v-if="showBorrowModal" class="modal-backdrop" @click.self="closeBorrowModal">
      <div class="modal-dialog" role="dialog" aria-modal="true" aria-label="Catat Peminjaman Alat">
        <div class="modal-head">
          <h3>Catat Peminjaman Alat</h3>
          <button type="button" @click="closeBorrowModal" class="icon-btn" aria-label="Tutup dialog">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <line x1="18" y1="6" x2="6" y2="18" />
              <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
          </button>
        </div>

        <form @submit.prevent="handleBorrowSubmit" class="modal-body">
          <div class="field">
            <label for="b-eq">Pilih Alat *</label>
            <select id="b-eq" v-model.number="borrowForm.equipment_id" required>
              <option value="">-- Pilih Alat Laboratorium --</option>
              <option v-for="eq in equipments" :key="eq.id" :value="eq.id">
                {{ eq.name }} ({{ conditionLabel(eq.condition) }}, Total Stok: {{ eq.quantity }})
              </option>
            </select>
            <span v-if="borrowErrors.equipment_id" class="field-err">{{ borrowErrors.equipment_id[0] }}</span>
          </div>

          <div class="field-grid">
            <div class="field">
              <label for="b-name">Nama Peminjam *</label>
              <input id="b-name" v-model="borrowForm.borrower_name" type="text" placeholder="Budi Santoso" required />
              <span v-if="borrowErrors.borrower_name" class="field-err">{{ borrowErrors.borrower_name[0] }}</span>
            </div>
            <div class="field">
              <label for="b-id">NIM / NIP Peminjam *</label>
              <input id="b-id" v-model="borrowForm.borrower_identifier" type="text" placeholder="24/544540/SV/25445" required />
              <span v-if="borrowErrors.borrower_identifier" class="field-err">{{ borrowErrors.borrower_identifier[0] }}</span>
            </div>
          </div>

          <div class="field-grid">
            <div class="field">
              <label for="b-qty">Jumlah Pinjam *</label>
              <input id="b-qty" v-model.number="borrowForm.quantity" type="number" min="1" required />
              <span v-if="borrowErrors.quantity" class="field-err">{{ borrowErrors.quantity[0] }}</span>
            </div>
            <div class="field">
              <label for="b-notes">Catatan (Opsional)</label>
              <input id="b-notes" v-model="borrowForm.notes" type="text" placeholder="Keperluan praktikum" />
            </div>
          </div>

          <div v-if="borrowSubmitError" class="banner banner-error">{{ borrowSubmitError }}</div>

          <div class="modal-foot">
            <button type="button" @click="closeBorrowModal" class="btn btn-surface">Batal</button>
            <button type="submit" class="btn btn-primary" :disabled="borrowSubmitLoading">
              <span v-if="borrowSubmitLoading" class="spinner" aria-hidden="true"></span>
              <span>{{ borrowSubmitLoading ? 'Menyimpan...' : 'Catat Peminjaman' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import apiClient from './api/axios.js'

// =================== STATE ===================
const isLoggedIn = ref(!!localStorage.getItem('auth_token'))
const activeTab = ref('equipments')

// Login
const loginForm = ref({ email: '', password: '' })
const loginLoading = ref(false)
const loginError = ref('')

// Logout
const logoutLoading = ref(false)

// Equipments
const equipments = ref([])
const tableLoading = ref(false)
const searchQuery = ref('')
const conditionFilter = ref('all')

const conditionFilters = [
  { value: 'all', label: 'Semua' },
  { value: 'baik', label: 'Baik' },
  { value: 'rusak_ringan', label: 'Ringan' },
  { value: 'rusak_berat', label: 'Berat' },
]

// Alert
const alertMessage = ref('')
const alertType = ref('success')

// Modal Add/Edit
const showModal = ref(false)
const editingEquipment = ref(null)
const equipmentForm = ref({ name: '', category: '', serial_number: '', condition: '', quantity: 1 })
const formErrors = ref({})
const submitLoading = ref(false)
const submitError = ref('')

// Delete
const showDeleteModal = ref(false)
const deletingEquipment = ref(null)
const deleteLoading = ref(false)

// Borrowings
const borrowings = ref([])
const borrowingsLoading = ref(false)
const showBorrowModal = ref(false)
const borrowForm = ref({ equipment_id: '', borrower_name: '', borrower_identifier: '', quantity: 1, notes: '' })
const borrowErrors = ref({})
const borrowSubmitLoading = ref(false)
const borrowSubmitError = ref('')
const returningId = ref(null)

// =================== COMPUTED ===================
const todayLabel = computed(() => {
  return new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  }).format(new Date())
})

const filteredEquipments = computed(() => {
  return equipments.value.filter(e => {
    const matchesCond = conditionFilter.value === 'all' || e.condition === conditionFilter.value
    if (!matchesCond) return false
    if (!searchQuery.value) return true
    const q = searchQuery.value.toLowerCase()
    return (
      e.name.toLowerCase().includes(q) ||
      e.category.toLowerCase().includes(q) ||
      e.serial_number.toLowerCase().includes(q)
    )
  })
})

const attentionCount = computed(() => {
  return countByCondition('rusak_ringan') + countByCondition('rusak_berat')
})

const totalUnits = computed(() => {
  return equipments.value.reduce((sum, e) => sum + (Number(e.quantity) || 0), 0)
})

const goodPercentage = computed(() => conditionShare('baik'))

const activeBorrowings = computed(() => {
  return borrowings.value.filter(b => b.status === 'borrowed')
})

const activeBorrowingsCount = computed(() => activeBorrowings.value.length)

// =================== HELPERS ===================
function countByCondition(cond) {
  return equipments.value.filter(e => e.condition === cond).length
}

function conditionShare(cond) {
  if (equipments.value.length === 0) return 0
  return Math.round((countByCondition(cond) / equipments.value.length) * 100)
}

function conditionLabel(cond) {
  const map = { baik: 'Baik', rusak_ringan: 'Rusak Ringan', rusak_berat: 'Rusak Berat' }
  return map[cond] || cond
}

function conditionBadge(cond) {
  const map = { baik: 'badge-success', rusak_ringan: 'badge-warning', rusak_berat: 'badge-danger' }
  return map[cond] || ''
}

function showAlert(msg, type = 'success') {
  alertMessage.value = msg
  alertType.value = type
  setTimeout(() => { alertMessage.value = '' }, 4000)
}

// =================== AUTH ===================
async function handleLogin() {
  loginLoading.value = true
  loginError.value = ''
  try {
    const res = await apiClient.post('/login', loginForm.value)
    localStorage.setItem('auth_token', res.data.token)
    isLoggedIn.value = true
    await Promise.all([loadEquipments(), loadBorrowings()])
  } catch (err) {
    loginError.value = err.response?.data?.message || 'Email atau password salah.'
  } finally {
    loginLoading.value = false
  }
}

async function handleLogout() {
  logoutLoading.value = true
  try {
    await apiClient.post('/logout')
  } catch (e) { /* ignore */ }
  localStorage.removeItem('auth_token')
  isLoggedIn.value = false
  equipments.value = []
  borrowings.value = []
  logoutLoading.value = false
}

// =================== EQUIPMENTS CRUD ===================
async function loadEquipments() {
  tableLoading.value = true
  try {
    const res = await apiClient.get('/equipments')
    equipments.value = res.data.data || res.data
  } catch (err) {
    showAlert('Gagal memuat data peralatan.', 'error')
  } finally {
    tableLoading.value = false
  }
}

function openAddModal() {
  editingEquipment.value = null
  equipmentForm.value = { name: '', category: '', serial_number: '', condition: '', quantity: 1 }
  formErrors.value = {}
  submitError.value = ''
  showModal.value = true
}

function openEditModal(eq) {
  editingEquipment.value = eq
  equipmentForm.value = { ...eq }
  formErrors.value = {}
  submitError.value = ''
  showModal.value = true
}

function closeModal() {
  showModal.value = false
  editingEquipment.value = null
}

async function handleSubmit() {
  submitLoading.value = true
  formErrors.value = {}
  submitError.value = ''
  try {
    if (editingEquipment.value) {
      const res = await apiClient.put(`/equipments/${editingEquipment.value.id}`, equipmentForm.value)
      const updated = res.data.data || res.data
      const idx = equipments.value.findIndex(e => e.id === updated.id)
      if (idx !== -1) equipments.value[idx] = updated
      showAlert('Peralatan berhasil diperbarui!')
    } else {
      const res = await apiClient.post('/equipments', equipmentForm.value)
      const created = res.data.data || res.data
      equipments.value.unshift(created)
      showAlert('Peralatan berhasil ditambahkan!')
    }
    closeModal()
  } catch (err) {
    if (err.response?.status === 422) {
      formErrors.value = err.response.data.errors || {}
      submitError.value = err.response.data.message || 'Validasi gagal, periksa kembali input Anda.'
    } else {
      submitError.value = err.response?.data?.message || 'Terjadi kesalahan. Coba lagi.'
    }
  } finally {
    submitLoading.value = false
  }
}

function confirmDelete(eq) {
  deletingEquipment.value = eq
  showDeleteModal.value = true
}

async function handleDelete() {
  deleteLoading.value = true
  try {
    await apiClient.delete(`/equipments/${deletingEquipment.value.id}`)
    equipments.value = equipments.value.filter(e => e.id !== deletingEquipment.value.id)
    showDeleteModal.value = false
    showAlert('Peralatan berhasil dihapus!')
  } catch (err) {
    showAlert('Gagal menghapus peralatan.', 'error')
  } finally {
    deleteLoading.value = false
  }
}

// =================== BORROWINGS ===================
async function switchToBorrowings() {
  activeTab.value = 'borrowings'
  await Promise.all([loadEquipments(), loadBorrowings()])
}

async function loadBorrowings() {
  borrowingsLoading.value = true
  try {
    const res = await apiClient.get('/borrowings')
    borrowings.value = res.data.data || []
  } catch (err) {
    showAlert('Gagal memuat data peminjaman.', 'error')
  } finally {
    borrowingsLoading.value = false
  }
}

function openBorrowModal() {
  borrowForm.value = { equipment_id: '', borrower_name: '', borrower_identifier: '', quantity: 1, notes: '' }
  borrowErrors.value = {}
  borrowSubmitError.value = ''
  showBorrowModal.value = true
}

function closeBorrowModal() {
  showBorrowModal.value = false
}

async function handleBorrowSubmit() {
  borrowSubmitLoading.value = true
  borrowErrors.value = {}
  borrowSubmitError.value = ''
  try {
    const res = await apiClient.post('/borrowings', borrowForm.value)
    const created = res.data.data
    borrowings.value.unshift(created)
    closeBorrowModal()
    showAlert('Peminjaman alat berhasil dicatat!')
  } catch (err) {
    if (err.response?.status === 422) {
      borrowErrors.value = err.response.data.errors || {}
      borrowSubmitError.value = err.response.data.message || 'Peminjaman ditolak karena aturan validasi/bisnis.'
    } else {
      borrowSubmitError.value = err.response?.data?.message || 'Terjadi kesalahan. Coba lagi.'
    }
  } finally {
    borrowSubmitLoading.value = false
  }
}

async function handleReturn(borrowing) {
  returningId.value = borrowing.id
  try {
    const res = await apiClient.post(`/borrowings/${borrowing.id}/return`)
    const updated = res.data.data
    const idx = borrowings.value.findIndex(b => b.id === updated.id)
    if (idx !== -1) borrowings.value[idx] = updated
    showAlert('Alat berhasil dikembalikan!')
  } catch (err) {
    showAlert(err.response?.data?.message || 'Gagal mengembalikan alat.', 'error')
  } finally {
    returningId.value = null
  }
}

// =================== LIFECYCLE ===================
onMounted(() => {
  if (isLoggedIn.value) {
    Promise.all([loadEquipments(), loadBorrowings()])
  }
})
</script>
