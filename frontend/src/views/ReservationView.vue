<script setup>
import { onMounted, reactive, ref } from 'vue';
import AlertMessage from '@/components/AlertMessage.vue';
import ReservationTimeline from '@/components/ReservationTimeline.vue';
import { useFlash } from '@/composables/useFlash';
import { gearService } from '@/services/gearService';
import { reservationService } from '@/services/reservationService';
import { getErrorMessage, getValidationErrors } from '@/utils/errors';
import { formatDateTime, localInputToIso } from '@/utils/format';

const { show } = useFlash();

const gears = ref([]);
const reservations = ref([]);
const loading = ref(true);
const submitting = ref(false);
const cancellingId = ref(null);
const errors = ref({});
const errorMessage = ref('');

const emptyForm = () => ({ gear_id: '', renter_name: '', quantity: 1, pickup_at: '', return_at: '' });
const form = reactive(emptyForm());

async function loadReservations() {
  reservations.value = await reservationService.list();
}

async function loadPage() {
  loading.value = true;

  try {
    const [gearList] = await Promise.all([gearService.list({ per_page: 50 }), loadReservations()]);
    gears.value = gearList.data;
  } catch (error) {
    errorMessage.value = getErrorMessage(error, 'Gagal memuat data.');
  } finally {
    loading.value = false;
  }
}

async function handleSubmit() {
  submitting.value = true;
  errors.value = {};
  errorMessage.value = '';

  try {
    const response = await reservationService.create({
      ...form,
      pickup_at: localInputToIso(form.pickup_at),
      return_at: localInputToIso(form.return_at),
    });

    show(response.message, 'success');
    Object.assign(form, emptyForm());
    await loadReservations();
  } catch (error) {
    errors.value = getValidationErrors(error);
    errorMessage.value = getErrorMessage(error, 'Gagal menyimpan reservasi.');
  } finally {
    submitting.value = false;
  }
}

async function handleCancel(reservation) {
  if (!window.confirm(`Batalkan pesanan ${reservation.renter_name}? Tidak ada pengembalian dana.`)) {
    return;
  }

  cancellingId.value = reservation.id;

  try {
    const response = await reservationService.cancel(reservation.id);
    show(response.message, 'success');
    await loadReservations();
  } catch (error) {
    show(getErrorMessage(error, 'Gagal membatalkan reservasi.'), 'error');
  } finally {
    cancellingId.value = null;
  }
}

onMounted(loadPage);
</script>

<template>
  <section>
    <div class="page-header">
      <div>
        <h1 class="page-title">Reservasi</h1>
        <p class="page-subtitle">
          Pesanan bisa dibatalkan paling lambat 12 jam sebelum waktu ambil. Tidak ada pengembalian dana.
        </p>
      </div>
    </div>

    <AlertMessage v-if="errorMessage" type="error" :message="errorMessage" />

    <ReservationTimeline v-if="!loading" :gears="gears" :reservations="reservations" />

    <h2 class="section-title">Reservasi baru</h2>
    <form class="reservation-form" novalidate @submit.prevent="handleSubmit">
      <div class="field">
        <label class="field__label" for="gear_id">Alat</label>
        <select id="gear_id" v-model="form.gear_id" class="input">
          <option value="" disabled>Pilih alat</option>
          <option v-for="gear in gears" :key="gear.id" :value="gear.id">
            {{ gear.name }} (stok {{ gear.stock }})
          </option>
        </select>
        <p v-if="errors.gear_id" class="field__error">{{ errors.gear_id }}</p>
      </div>
      <div class="field">
        <label class="field__label" for="renter_name">Nama penyewa</label>
        <input id="renter_name" v-model.trim="form.renter_name" type="text" maxlength="100" class="input" />
        <p v-if="errors.renter_name" class="field__error">{{ errors.renter_name }}</p>
      </div>
      <div class="field">
        <label class="field__label" for="quantity">Jumlah</label>
        <input id="quantity" v-model.number="form.quantity" type="number" min="1" class="input" />
        <p v-if="errors.quantity" class="field__error">{{ errors.quantity }}</p>
      </div>
      <div class="field">
        <label class="field__label" for="pickup_at">Waktu ambil</label>
        <input id="pickup_at" v-model="form.pickup_at" type="datetime-local" class="input" />
        <p v-if="errors.pickup_at" class="field__error">{{ errors.pickup_at }}</p>
      </div>
      <div class="field">
        <label class="field__label" for="return_at">Waktu kembali</label>
        <input id="return_at" v-model="form.return_at" type="datetime-local" class="input" />
        <p v-if="errors.return_at" class="field__error">{{ errors.return_at }}</p>
      </div>
      <button type="submit" class="btn btn--primary reservation-form__submit" :disabled="submitting">
        {{ submitting ? 'Menyimpan...' : 'Simpan reservasi' }}
      </button>
    </form>

    <h2 class="section-title">Semua reservasi</h2>
    <div class="table-wrapper">
      <table class="table">
        <thead>
          <tr>
            <th>Penyewa</th>
            <th>Alat</th>
            <th class="text-right">Jumlah</th>
            <th>Ambil</th>
            <th>Kembali</th>
            <th class="text-right">Status</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading || !reservations.length">
            <td colspan="6" class="table__state">{{ loading ? 'Memuat data...' : 'Belum ada reservasi.' }}</td>
          </tr>
          <tr v-for="reservation in reservations" :key="reservation.id">
            <td data-label="Penyewa"><strong>{{ reservation.renter_name }}</strong></td>
            <td data-label="Alat">{{ reservation.gear_name }}</td>
            <td data-label="Jumlah" class="text-right">{{ reservation.quantity }}</td>
            <td data-label="Ambil">{{ formatDateTime(reservation.pickup_at) }}</td>
            <td data-label="Kembali">{{ formatDateTime(reservation.return_at) }}</td>
            <td data-label="Status" class="text-right">
              <span v-if="reservation.cancelled_at">Dibatalkan</span>
              <button
                v-else-if="reservation.can_cancel"
                type="button"
                class="btn btn--danger btn--sm"
                :disabled="cancellingId === reservation.id"
                @click="handleCancel(reservation)"
              >
                Batalkan
              </button>
              <span v-else>Tidak bisa dibatalkan</span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>

<style scoped>
.section-title {
  margin: 2.5rem 0 1rem;
  font-size: 1.2rem;
}

.reservation-form {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1rem;
  align-items: start;
}

.reservation-form__submit {
  grid-column: 1 / -1;
  justify-self: start;
  min-height: 44px;
}

.table__state {
  text-align: center;
  padding: 2rem 1rem;
  color: var(--color-muted);
}
</style>
