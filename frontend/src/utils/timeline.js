const DAY_MS = 24 * 60 * 60 * 1000;

export function startOfDay(date) {
  return new Date(date.getFullYear(), date.getMonth(), date.getDate());
}

export function buildDays(start, count) {
  return Array.from(
    { length: count },
    (_, index) => new Date(start.getFullYear(), start.getMonth(), start.getDate() + index),
  );
}

/**
 * Group active reservations per gear and place each one on the timeline.
 * Overlapping reservations of the same gear go to separate lanes.
 */
export function buildRows(gears, reservations, start, dayCount) {
  const from = start.getTime();
  const span = dayCount * DAY_MS;
  const names = new Map(gears.map((gear) => [gear.id, gear]));
  const rows = new Map();

  const visible = reservations
    .filter((item) => !item.cancelled_at)
    .map((item) => ({ item, begin: Date.parse(item.pickup_at), end: Date.parse(item.return_at) }))
    .filter(({ begin, end }) => end > from && begin < from + span)
    .sort((a, b) => a.begin - b.begin);

  for (const { item, begin, end } of visible) {
    if (!rows.has(item.gear_id)) {
      rows.set(item.gear_id, {
        id: item.gear_id,
        name: item.gear_name,
        stock: names.get(item.gear_id)?.stock ?? null,
        laneEnds: [],
        bars: [],
      });
    }

    const row = rows.get(item.gear_id);
    let lane = row.laneEnds.findIndex((laneEnd) => laneEnd <= begin);
    if (lane === -1) lane = row.laneEnds.length;
    row.laneEnds[lane] = end;

    const left = (Math.max(begin, from) - from) / span;
    const right = (Math.min(end, from + span) - from) / span;
    row.bars.push({ item, lane, left: left * 100, width: (right - left) * 100 });
  }

  return [...rows.values()].sort((a, b) => a.name.localeCompare(b.name, 'id'));
}
