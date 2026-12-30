<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AlertMessage from '@/components/AlertMessage.vue';
import { env } from '@/config/env';
import { useAuth } from '@/composables/useAuth';
import { useFlash } from '@/composables/useFlash';
import { getErrorMessage, getValidationErrors } from '@/utils/errors';

const route = useRoute();
const router = useRouter();
const { login } = useAuth();
const { show, clear } = useFlash();

const form = reactive({ email: '', password: '' });
const errors = ref({});
const errorMessage = ref('');
const submitting = ref(false);

async function handleSubmit() {
  submitting.value = true;
  errors.value = {};
  errorMessage.value = '';

  try {
    await login(form);
    clear();
    show('Login berhasil. Selamat datang!', 'success');

    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : null;
    // Only allow internal redirects (prevents open-redirect).
    router.replace(redirect?.startsWith('/') && !redirect.startsWith('//') ? redirect : { name: 'gears.index' });
  } catch (error) {
    errors.value = getValidationErrors(error);
    if (!Object.keys(errors.value).length) {
      errorMessage.value = getErrorMessage(error, 'Login gagal.');
    }
  } finally {
    submitting.value = false;
  }
}
</script>

<template>
  <section class="login">
    <div class="login__art" aria-hidden="true">
      <svg viewBox="0 0 600 420" fill="none" stroke="#16181a" stroke-width="5" stroke-linejoin="round" stroke-linecap="round">
        <path d="M30 350h540" />
        <path d="M95 350C120 210 190 110 300 90c110 20 180 120 205 260z" fill="#fff" />
        <path d="M300 90c110 20 180 120 205 260h-80C405 230 365 140 300 90z" fill="#16181a" />
        <path d="M95 350C190 300 260 210 300 90" />
        <path d="M425 350C405 230 365 140 300 90" />
        <path d="M205 350c8-70 35-115 70-135 32 25 50 70 55 135z" fill="#ffd400" />
        <path d="M275 215v135" />
        <path d="m130 235-85 115M470 235l85 115" stroke-width="3" />
        <path d="m38 338 14 24M562 338l-14 24" />
      </svg>
    </div>

    <div class="login__card">
      <h1 class="login__title">{{ env.appName }}</h1>
      <p class="login__subtitle">Masuk untuk mengelola alat dan reservasi.</p>

      <AlertMessage v-if="errorMessage" type="error" :message="errorMessage" class="login__alert" />

      <form novalidate @submit.prevent="handleSubmit">
        <div class="field">
          <label class="field__label" for="email">Email</label>
          <input
            id="email"
            v-model.trim="form.email"
            type="email"
            class="input"
            :class="{ 'input--invalid': errors.email }"
            autocomplete="username"
            placeholder="admin@summitgear.test"
            required
          />
          <p v-if="errors.email" class="field__error">{{ errors.email }}</p>
        </div>

        <div class="field">
          <label class="field__label" for="password">Password</label>
          <input
            id="password"
            v-model="form.password"
            type="password"
            class="input"
            :class="{ 'input--invalid': errors.password }"
            autocomplete="current-password"
            required
          />
          <p v-if="errors.password" class="field__error">{{ errors.password }}</p>
        </div>

        <button type="submit" class="btn btn--primary btn--block" :disabled="submitting">
          {{ submitting ? 'Memproses...' : 'Masuk' }}
        </button>
      </form>
    </div>
  </section>
</template>

<style scoped>
.login {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  min-height: 100vh;
}

.login__art {
  display: grid;
  place-items: center;
  padding: 2rem;
  background: var(--color-accent);
}

.login__art svg {
  width: min(100%, 560px);
}

.login__card {
  align-self: center;
  width: 100%;
  max-width: 420px;
  margin: 0 auto;
  padding: 2rem 1.25rem;
}

.login__title {
  margin: 0;
  font-size: 2.25rem;
  line-height: 1.1;
  letter-spacing: -0.03em;
}

.login__subtitle {
  margin: 0.5rem 0 2rem;
  color: var(--color-muted);
}

.login__alert {
  margin-bottom: 1rem;
}

.field + .field {
  margin-top: 1rem;
}

.btn--block {
  min-height: 44px;
  margin-top: 1.5rem;
}

@media (max-width: 760px) {
  .login {
    grid-template-columns: minmax(0, 1fr);
    grid-template-rows: 34vh auto;
  }

  .login__art {
    padding: 1rem;
  }

  .login__art svg {
    height: 28vh;
  }

  .login__card {
    align-self: start;
  }
}
</style>
