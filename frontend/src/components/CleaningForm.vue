<script setup>
import { reactive, ref } from 'vue';
import AlertMessage from '@/components/AlertMessage.vue';
import { gearService } from '@/services/gearService';
import { getErrorMessage, getValidationErrors } from '@/utils/errors';
import { formatDateTime, localInputToIso } from '@/utils/format';

const props = defineProps({
  gear: { type: Object, required: true },
});

const saved = ref(props.gear);
const form = reactive({ cleaning_level: 'light', cleaning_done_at: '' });
const errors = ref({});
const message = ref('');
const messageType = ref('success');
const saving = ref(false);

async function handleSubmit() {
  saving.value = true;
  errors.value = {};
  message.value = '';

  try {
    const response = await gearService.recordCleaning(saved.value.id, {
      cleaning_level: form.cleaning_level,
      cleaning_done_at: localInputToIso(form.cleaning_done_at),
    });

    saved.value = response.data;
    message.value = response.message;
    messageType.value = 'success';
  } catch (error) {
    errors.value = getValidationErrors(error);
    message.value = getErrorMessage(error, 'Gagal menyimpan catatan.');
    messageType.value = 'error';
  } finally {
    saving.value = false;
  }
}
</script>

<template>
  <form class="cleaning" novalidate @submit.prevent="handleSubmit">
    <h2 class="cleaning__title">Catatan pembersihan</h2>
    <p v-if="saved.cleaning_done_at" class="cleaning__info">
      Terakhir: kotor {{ saved.cleaning_level_label.toLowerCase() }}, selesai
      {{ formatDateTime(saved.cleaning_done_at) }}. Siap disewa mulai
      <strong>{{ formatDateTime(saved.ready_at) }}</strong>.
    </p>
    <p v-else class="cleaning__info">Belum ada catatan. Alat dianggap bersih.</p>

    <AlertMessage v-if="message" :type="messageType" :message="message" />

    <div class="cleaning__fields">
      <div class="field">
        <label class="field__label" for="cleaning_level">Seberapa kotor</label>
        <select id="cleaning_level" v-model="form.cleaning_level" class="input">
          <option value="light">Ringan</option>
          <option value="medium">Sedang</option>
          <option value="heavy">Berat</option>
        </select>
        <p v-if="errors.cleaning_level" class="field__error">{{ errors.cleaning_level }}</p>
      </div>
      <div class="field">
        <label class="field__label" for="cleaning_done_at">Perkiraan selesai</label>
        <input id="cleaning_done_at" v-model="form.cleaning_done_at" type="datetime-local" class="input" />
        <p v-if="errors.cleaning_done_at" class="field__error">{{ errors.cleaning_done_at }}</p>
      </div>
    </div>

    <button type="submit" class="btn btn--outline" :disabled="saving">
      {{ saving ? 'Menyimpan...' : 'Simpan catatan' }}
    </button>
  </form>
</template>

<style scoped>
.cleaning {
  margin-top: 2.5rem;
  padding-top: 1.5rem;
  border-top: 1px solid var(--color-border);
}

.cleaning__title {
  margin: 0;
  font-size: 1.2rem;
}

.cleaning__info {
  color: var(--color-muted);
}

.cleaning__fields {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1rem;
  margin: 1rem 0;
}
</style>
