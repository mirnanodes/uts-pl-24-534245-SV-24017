const rupiah = new Intl.NumberFormat('id-ID', {
  style: 'currency',
  currency: 'IDR',
  maximumFractionDigits: 0,
});

export function formatRupiah(value) {
  return rupiah.format(Number(value) || 0);
}

const dateTime = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' });

export function formatDateTime(value) {
  return value ? dateTime.format(new Date(value)) : '-';
}

/**
 * Value of <input type="datetime-local"> (local time) -> ISO string in UTC.
 */
export function localInputToIso(value) {
  return value ? new Date(value).toISOString() : '';
}
