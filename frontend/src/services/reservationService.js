import { http } from '@/api/http';

export const reservationService = {
  async list() {
    const { data } = await http.get('/reservations');

    return data.data;
  },

  async create(payload) {
    const { data } = await http.post('/reservations', payload);

    return data;
  },

  async cancel(id) {
    const { data } = await http.patch(`/reservations/${encodeURIComponent(id)}/cancel`);

    return data;
  },
};
