<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { env } from '@/config/env';
import { useAuth } from '@/composables/useAuth';
import { useFlash } from '@/composables/useFlash';

const route = useRoute();
const router = useRouter();
const { user, logout } = useAuth();
const { show } = useFlash();
const loggingOut = ref(false);

async function handleLogout() {
  loggingOut.value = true;

  try {
    await logout();
    show('Anda telah logout.', 'success');
  } finally {
    loggingOut.value = false;
    router.replace({ name: 'login' });
  }
}
</script>

<template>
  <header class="header">
    <div class="header__inner">
      <RouterLink :to="{ name: 'gears.index' }" class="brand" :aria-label="env.appName">
        <svg class="brand__logo" viewBox="0 0 32 32" aria-hidden="true">
          <path d="M3 26 16 6l13 20z" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round" />
          <path d="M11 26 16 16l5 10z" fill="currentColor" />
        </svg>
        <span class="brand__name">{{ env.appName }}</span>
      </RouterLink>

      <nav class="nav" aria-label="Navigasi utama">
        <RouterLink
          :to="{ name: 'gears.index' }"
          :class="['nav__link', { 'router-link-active': route.path.startsWith('/gears') }]"
        >Alat</RouterLink>
        <RouterLink :to="{ name: 'reservations.index' }" class="nav__link">Reservasi</RouterLink>
      </nav>

      <div class="header__user">
        <span class="header__name" :title="user?.email">{{ user?.name }}</span>
        <button type="button" class="btn btn--outline btn--sm" :disabled="loggingOut" @click="handleLogout">
          {{ loggingOut ? 'Keluar...' : 'Logout' }}
        </button>
      </div>
    </div>
  </header>
</template>

<style scoped>
.header {
  position: sticky;
  top: 0;
  z-index: 10;
  background: var(--color-bg);
  border-bottom: 1px solid var(--color-border);
}

.header__inner {
  max-width: var(--max-width);
  min-height: 60px;
  margin: 0 auto;
  padding: 0 1.25rem;
  display: flex;
  align-items: center;
  gap: 2rem;
}

.brand {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 1.1rem;
  font-weight: 700;
  letter-spacing: -0.01em;
  text-decoration: none;
}

.brand__logo {
  width: 26px;
  height: 26px;
}

.nav {
  display: flex;
  align-self: stretch;
  gap: 1.5rem;
  flex: 1;
}

.nav__link {
  display: flex;
  align-items: center;
  min-height: 44px;
  color: var(--color-muted);
  font-weight: 600;
  text-decoration: none;
  border-block: 3px solid transparent;
}

.nav__link:hover {
  color: var(--color-ink);
}

.nav__link.router-link-active {
  color: var(--color-ink);
  border-bottom-color: var(--color-accent);
}

.header__user {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.header__name {
  font-size: 0.9rem;
  color: var(--color-muted);
}

@media (max-width: 640px) {
  .header__inner {
    gap: 1rem;
  }

  .nav {
    gap: 1rem;
  }

  .brand__name,
  .header__name {
    display: none;
  }
}
</style>
