<template>
  <section class="not-found">
    <h1 class="page-title">Halaman tidak ditemukan</h1>
    <p class="page-subtitle">Alamat ini tidak ada atau sudah dipindah.</p>
    <RouterLink :to="{ name: 'gears.index' }" class="btn btn--primary">Ke daftar alat</RouterLink>
  </section>
</template>

<style scoped>
.not-found {
  max-width: 480px;
  margin: 3rem auto;
  padding: 2rem;
}

.not-found .btn {
  margin-top: 1rem;
}
</style>
