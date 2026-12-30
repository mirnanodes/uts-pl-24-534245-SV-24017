<script setup>
import { computed } from 'vue';
import { formatDateTime } from '@/utils/format';
import { buildDays, buildRows, startOfDay } from '@/utils/timeline';

const DAY_COUNT = 14;

const props = defineProps({
  gears: { type: Array, required: true },
  reservations: { type: Array, required: true },
});

const start = startOfDay(new Date());
const days = buildDays(start, DAY_COUNT);
const weekday = new Intl.DateTimeFormat('id-ID', { weekday: 'short' });

const rows = computed(() => buildRows(props.gears, props.reservations, start, DAY_COUNT));

function describe({ item }) {
  return `${item.renter_name}, ${item.quantity} unit, ${formatDateTime(item.pickup_at)} sampai ${formatDateTime(item.return_at)}`;
}
</script>

<template>
  <div class="timeline" role="region" aria-label="Jadwal reservasi 14 hari ke depan" tabindex="0">
    <div class="timeline__inner">
      <div class="timeline__head">
        <span class="timeline__label">14 hari ke depan</span>
        <div class="timeline__days">
          <span v-for="(day, index) in days" :key="index" :class="['day', { 'day--today': index === 0 }]">
            {{ weekday.format(day) }} <strong>{{ day.getDate() }}</strong>
          </span>
        </div>
      </div>

      <p v-if="!rows.length" class="timeline__empty">Tidak ada alat yang dipesan dalam 14 hari ke depan.</p>

      <div v-for="row in rows" :key="row.id" class="timeline__row">
        <span class="timeline__label">
          <strong>{{ row.name }}</strong>
          <small v-if="row.stock !== null">Stok {{ row.stock }}</small>
        </span>
        <div class="timeline__track" :style="{ minHeight: `${row.laneEnds.length * 34 + 10}px` }">
          <span
            v-for="bar in row.bars"
            :key="bar.item.id"
            class="bar"
            role="img"
            :aria-label="describe(bar)"
            :title="describe(bar)"
            :style="{ left: `${bar.left}%`, width: `${bar.width}%`, top: `${bar.lane * 34 + 7}px` }"
          >
            {{ bar.item.quantity }}× {{ bar.item.renter_name }}
          </span>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.timeline {
  --label-width: 200px;
  overflow-x: auto;
}

.timeline__inner {
  min-width: 860px;
}

.timeline__head,
.timeline__row {
  display: grid;
  grid-template-columns: var(--label-width) minmax(0, 1fr);
  border-bottom: 1px solid var(--color-border);
}

.timeline__head {
  border-bottom-color: var(--color-ink);
}

.timeline__label {
  align-self: center;
  padding: 0.5rem 1rem 0.5rem 0;
  font-size: 0.9rem;
  line-height: 1.3;
}

.timeline__label small {
  display: block;
  font-size: 0.85rem;
  color: var(--color-muted);
}

.timeline__days {
  display: grid;
  grid-template-columns: repeat(14, minmax(0, 1fr));
}

.day {
  padding: 0.4rem 0;
  font-size: 0.85rem;
  text-align: center;
  color: var(--color-muted);
}

.day strong {
  display: block;
  font-size: 1rem;
  color: var(--color-ink);
}

.day--today {
  background: var(--color-ink);
  color: #fff;
}

.day--today strong {
  color: #fff;
}

.timeline__track {
  position: relative;
  background: repeating-linear-gradient(
    to right,
    var(--color-border) 0 1px,
    transparent 1px calc(100% / 14)
  );
}

.bar {
  position: absolute;
  height: 30px;
  padding: 0 0.5rem;
  overflow: hidden;
  font-size: 0.85rem;
  font-weight: 600;
  line-height: 30px;
  white-space: nowrap;
  text-overflow: ellipsis;
  color: var(--color-ink);
  background: var(--color-accent);
  border-radius: var(--radius);
}

.timeline__empty {
  margin: 0;
  padding: 1.5rem 0;
  color: var(--color-muted);
}

@media (max-width: 640px) {
  .timeline {
    --label-width: 120px;
  }

  .timeline__inner {
    min-width: 780px;
  }
}
</style>
