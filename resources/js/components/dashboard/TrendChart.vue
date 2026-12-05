<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from "vue";

const props = defineProps<{
  dates: string[]; // 'YYYY-MM-DD', harian, urut naik
  values: number[]; // total unit terinstal (kumulatif) pada tanggal itu
  todayTotal: number;
}>();

type Preset = "7" | "30" | "90" | "all" | "custom";
type Granularity = "day" | "week" | "month";
interface Bucket {
  start: string;
  end: string;
  value: number;
  delta: number;
}

const MONTHS = [
  "Jan",
  "Feb",
  "Mar",
  "Apr",
  "Mei",
  "Jun",
  "Jul",
  "Agu",
  "Sep",
  "Okt",
  "Nov",
  "Des",
];
const DAY = 86_400_000;

const pad = (n: number) => String(n).padStart(2, "0");
const utc = (s: string) => Date.UTC(+s.slice(0, 4), +s.slice(5, 7) - 1, +s.slice(8, 10));
const ymd = (t: number) => {
  const d = new Date(t);
  return `${d.getUTCFullYear()}-${pad(d.getUTCMonth() + 1)}-${pad(d.getUTCDate())}`;
};
const fmtDay = (s: string) =>
  `${+s.slice(8, 10)} ${MONTHS[+s.slice(5, 7) - 1]} ${s.slice(0, 4)}`;
const shortDay = (s: string) => `${+s.slice(8, 10)}/${+s.slice(5, 7)}`;
const monthShort = (s: string) => `${MONTHS[+s.slice(5, 7) - 1]} ${s.slice(2, 4)}`;
const monthFull = (s: string) => `${MONTHS[+s.slice(5, 7) - 1]} ${s.slice(0, 4)}`;

// ---------- filter rentang tanggal ----------
const preset = ref<Preset>("all");
const customFrom = ref("");
const customTo = ref("");
const open = ref(false);
const filterRoot = ref<HTMLElement | null>(null);

const presets: { value: Preset; label: string }[] = [
  { value: "7", label: "7 hari" },
  { value: "30", label: "30 hari" },
  { value: "90", label: "90 hari" },
  { value: "all", label: "Semua" },
];

const setPreset = (p: Preset) => {
  preset.value = p;
  customFrom.value = "";
  customTo.value = "";
};

const hasData = computed(() => props.dates.length > 0);
const firstDate = computed(() => props.dates[0] ?? "");
const lastDate = computed(() => props.dates[props.dates.length - 1] ?? "");

const range = computed(() => {
  if (!hasData.value) return { from: "", to: "" };

  let from = firstDate.value;
  let to = lastDate.value;

  if (preset.value === "custom") {
    if (customFrom.value) from = customFrom.value;
    if (customTo.value) to = customTo.value;
  } else if (preset.value !== "all") {
    const f = ymd(utc(lastDate.value) - (Number(preset.value) - 1) * DAY);
    from = f > firstDate.value ? f : firstDate.value;
  }

  if (from < firstDate.value) from = firstDate.value;
  if (to > lastDate.value) to = lastDate.value;

  return { from, to };
});

const slice = computed(() => {
  const { from, to } = range.value;
  let a = -1;
  let b = -1;

  for (let i = 0; i < props.dates.length; i++) {
    if (a === -1 && props.dates[i] >= from) a = i;
    if (props.dates[i] <= to) b = i;
  }

  return a === -1 || b === -1 || a > b ? null : { a, b };
});

const granularity = computed<Granularity>(() => {
  const s = slice.value;
  if (!s) return "day";
  const n = s.b - s.a + 1;
  return n <= 31 ? "day" : n <= 186 ? "week" : "month";
});

const granularityLabel = computed(
  () => ({ day: "per hari", week: "per minggu", month: "per bulan" }[granularity.value])
);

// Nilai batang = total terinstal pada akhir periode (kumulatif)
const buckets = computed<Bucket[]>(() => {
  const s = slice.value;
  if (!s) return [];

  const out: Bucket[] = [];
  let currentKey: string | number | null = null;

  for (let i = s.a; i <= s.b; i++) {
    const key =
      granularity.value === "day"
        ? props.dates[i]
        : granularity.value === "week"
        ? Math.floor((s.b - i) / 7) // jendela 7 hari yang berakhir di tanggal akhir
        : props.dates[i].slice(0, 7);

    if (key !== currentKey) {
      out.push({
        start: props.dates[i],
        end: props.dates[i],
        value: props.values[i],
        delta: 0,
      });
      currentKey = key;
    } else {
      const last = out[out.length - 1];
      last.end = props.dates[i];
      last.value = props.values[i];
    }
  }

  out.forEach((b, k) => {
    const prev = k > 0 ? out[k - 1].value : s.a > 0 ? props.values[s.a - 1] : 0;
    b.delta = b.value - prev;
  });

  return out;
});

// ---------- geometri ----------
const box = ref<HTMLElement | null>(null);
const width = ref(640);
let observer: ResizeObserver | undefined;

const M = { l: 34, r: 10, t: 30, b: 28 };
const H = computed(() => (width.value < 480 ? 220 : 260));

const niceStep = (v: number) => {
  const p = Math.pow(10, Math.floor(Math.log10(v)));
  const f = v / p;
  return (f <= 1 ? 1 : f <= 2 ? 2 : f <= 5 ? 5 : 10) * p;
};

const yMax = computed(() =>
  Math.max(1, props.todayTotal, ...buckets.value.map((b) => b.value))
);
const tickStep = computed(() => Math.max(1, niceStep(yMax.value / 4)));
const yTop = computed(() => tickStep.value * Math.ceil(yMax.value / tickStep.value));
const ticks = computed(() => {
  const out: number[] = [];
  for (let v = 0; v <= yTop.value + 1e-9; v += tickStep.value) out.push(Math.round(v));
  return out;
});

const geo = computed(() => {
  const n = buckets.value.length;
  const plotW = Math.max(10, width.value - M.l - M.r);
  const plotH = H.value - M.t - M.b;
  const step = n > 0 ? plotW / n : plotW;
  const barW = Math.min(36, step * 0.68);
  const y = (v: number) => M.t + plotH - (v / yTop.value) * plotH;

  const bars = buckets.value.map((b, i) => {
    const x = M.l + step * i + (step - barW) / 2;
    const top = y(b.value);
    return {
      i,
      x,
      top,
      w: barW,
      h: M.t + plotH - top,
      cx: x + barW / 2,
      colX: M.l + step * i,
      colW: step,
    };
  });

  return { n, plotW, plotH, step, y, bars };
});

// batang dengan sudut atas membulat
const barPath = (b: { x: number; top: number; w: number; h: number }) => {
  if (b.h <= 0) return "";
  const r = Math.min(6, b.w / 2, b.h);
  const x2 = b.x + b.w;
  const bottom = b.top + b.h;
  return `M ${b.x} ${bottom} L ${b.x} ${b.top + r} Q ${b.x} ${b.top} ${b.x + r} ${
    b.top
  } L ${x2 - r} ${b.top} Q ${x2} ${b.top} ${x2} ${b.top + r} L ${x2} ${bottom} Z`;
};

const labelEvery = computed(() =>
  Math.max(1, Math.ceil(46 / Math.max(1, geo.value.step)))
);
const showLabel = (i: number) => (geo.value.n - 1 - i) % labelEvery.value === 0;
const bucketLabel = (b: Bucket) =>
  granularity.value === "month" ? monthShort(b.end) : shortDay(b.end);

// garis referensi (hari ini)
const refLine = computed(() => {
  const y = geo.value.y(props.todayTotal);
  const text = `Hari ini: ${props.todayTotal}`;
  const w = 12 + text.length * 6.3;
  const x = width.value - M.r - w;
  const above = y - 22 >= 2;
  return { y, text, w, x, boxY: above ? y - 22 : y + 4 };
});

// ---------- tooltip ----------
const hoverIdx = ref<number | null>(null);

const tip = computed(() => {
  const i = hoverIdx.value;
  if (i === null) return null;

  const b = buckets.value[i];
  const bar = geo.value.bars[i];
  if (!b || !bar) return null;

  const TW = 176;
  const left = Math.min(Math.max(bar.cx - TW / 2, 4), Math.max(4, width.value - TW - 4));
  const top = Math.max(4, bar.top - 84);

  const title =
    granularity.value === "month"
      ? monthFull(b.start)
      : b.start === b.end
      ? fmtDay(b.start)
      : `${fmtDay(b.start)} – ${fmtDay(b.end)}`;

  const delta =
    b.delta > 0
      ? `▲ +${b.delta} dari periode sebelumnya`
      : b.delta < 0
      ? `▼ ${b.delta} dari periode sebelumnya`
      : "Tidak ada penambahan";

  return { left, top, TW, title, total: b.value, delta };
});

const rangeText = computed(() => {
  if (!slice.value) return "";
  return `${fmtDay(range.value.from)} – ${fmtDay(range.value.to)} · ${
    granularityLabel.value
  }`;
});

// ---------- siklus hidup ----------
const onDocClick = (e: MouseEvent) => {
  if (open.value && filterRoot.value && !filterRoot.value.contains(e.target as Node))
    open.value = false;
};

onMounted(() => {
  if (box.value) {
    width.value = Math.max(240, Math.floor(box.value.clientWidth));
    observer = new ResizeObserver((entries) => {
      const w = entries[0]?.contentRect.width;
      if (w) width.value = Math.max(240, Math.floor(w));
    });
    observer.observe(box.value);
  }
  document.addEventListener("click", onDocClick);
});

onBeforeUnmount(() => {
  observer?.disconnect();
  document.removeEventListener("click", onDocClick);
});

const inputClass =
  "h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50";
</script>

<template>
  <div class="grid min-w-0 content-start gap-3 rounded-lg border p-4">
    <div class="flex items-start justify-between gap-3">
      <div class="min-w-0">
        <h2 class="font-medium">Tren Instalasi</h2>
        <p v-if="rangeText" class="text-xs text-muted-foreground">{{ rangeText }}</p>
        <p class="text-xs text-muted-foreground">
          Total unit terinstal (Lengkap + Pending), menurut tanggal instalasi.
        </p>
      </div>

      <div ref="filterRoot" class="relative shrink-0">
        <button
          type="button"
          class="relative inline-flex size-9 items-center justify-center rounded-md border hover:bg-muted"
          aria-label="Filter rentang tanggal"
          :aria-expanded="open"
          @click="open = !open"
        >
          <svg
            viewBox="0 0 24 24"
            class="size-4"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
          >
            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3" />
          </svg>
          <span
            v-if="preset !== 'all'"
            class="absolute -right-0.5 -top-0.5 size-2.5 rounded-full bg-amber-500"
          />
        </button>

        <div
          v-if="open"
          class="absolute right-0 top-full z-20 mt-2 grid w-64 gap-3 rounded-lg border bg-background p-3 text-foreground shadow-md"
        >
          <div class="grid grid-cols-4 gap-1">
            <button
              v-for="p in presets"
              :key="p.value"
              type="button"
              class="rounded-md border px-1 py-1.5 text-xs"
              :class="
                preset === p.value
                  ? 'bg-primary text-primary-foreground'
                  : 'hover:bg-muted'
              "
              @click="setPreset(p.value)"
            >
              {{ p.label }}
            </button>
          </div>

          <div class="grid gap-2">
            <label class="grid gap-1 text-xs text-muted-foreground">
              Dari
              <input
                type="date"
                :min="firstDate"
                :max="lastDate"
                v-model="customFrom"
                :class="inputClass"
                @change="preset = 'custom'"
              />
            </label>
            <label class="grid gap-1 text-xs text-muted-foreground">
              Sampai
              <input
                type="date"
                :min="firstDate"
                :max="lastDate"
                v-model="customTo"
                :class="inputClass"
                @change="preset = 'custom'"
              />
            </label>
          </div>

          <button
            type="button"
            class="rounded-md border px-3 py-1.5 text-xs hover:bg-muted"
            @click="setPreset('all')"
          >
            Atur ulang
          </button>
        </div>
      </div>
    </div>

    <p
      v-if="!hasData"
      class="rounded-md border px-4 py-8 text-center text-sm text-muted-foreground"
    >
      Belum ada data instalasi.
    </p>
    <p
      v-else-if="!slice"
      class="rounded-md border px-4 py-8 text-center text-sm text-muted-foreground"
    >
      Tidak ada data pada rentang ini. Periksa tanggal "Dari" dan "Sampai".
    </p>

    <div v-else ref="box" class="relative w-full overflow-hidden text-muted-foreground">
      <svg
        :width="width"
        :height="H"
        class="block max-w-full"
        role="img"
        aria-label="Grafik tren instalasi"
        @mouseleave="hoverIdx = null"
      >
        <defs>
          <linearGradient id="trendGradient" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#fcd34d" />
            <stop offset="100%" stop-color="#f59e0b" stop-opacity="0.55" />
          </linearGradient>
        </defs>

        <!-- grid dan sumbu Y -->
        <g>
          <template v-for="t in ticks" :key="t">
            <line
              :x1="M.l"
              :x2="width - M.r"
              :y1="geo.y(t)"
              :y2="geo.y(t)"
              stroke="currentColor"
              stroke-opacity="0.15"
            />
            <text
              :x="M.l - 6"
              :y="geo.y(t) + 3"
              text-anchor="end"
              font-size="10"
              fill="currentColor"
            >
              {{ t }}
            </text>
          </template>
        </g>

        <!-- batang -->
        <g>
          <path
            v-for="bar in geo.bars"
            :key="bar.i"
            :d="barPath(bar)"
            fill="url(#trendGradient)"
            :opacity="hoverIdx === null || hoverIdx === bar.i ? 1 : 0.55"
          />
        </g>

        <!-- label sumbu X -->
        <g>
          <template v-for="(b, i) in buckets" :key="i">
            <text
              v-if="showLabel(i)"
              :x="geo.bars[i].cx"
              :y="H - 8"
              text-anchor="middle"
              font-size="10"
              fill="currentColor"
            >
              {{ bucketLabel(b) }}
            </text>
          </template>
        </g>

        <!-- garis referensi: total terinstal hari ini -->
        <g>
          <line
            :x1="M.l"
            :x2="width - M.r"
            :y1="refLine.y"
            :y2="refLine.y"
            stroke="#ef4444"
            stroke-width="1.5"
            stroke-dasharray="5 4"
          />
          <rect
            :x="refLine.x"
            :y="refLine.boxY"
            :width="refLine.w"
            height="18"
            rx="4"
            fill="#ef4444"
          />
          <text
            :x="refLine.x + refLine.w / 2"
            :y="refLine.boxY + 12.5"
            text-anchor="middle"
            font-size="10.5"
            font-weight="600"
            fill="#ffffff"
          >
            {{ refLine.text }}
          </text>
        </g>

        <!-- area sentuh/hover per kolom -->
        <g>
          <rect
            v-for="bar in geo.bars"
            :key="bar.i"
            :x="bar.colX"
            :y="M.t"
            :width="bar.colW"
            :height="geo.plotH"
            fill="transparent"
            @mouseenter="hoverIdx = bar.i"
            @click="hoverIdx = bar.i"
          />
        </g>
      </svg>

      <div
        v-if="tip"
        class="pointer-events-none absolute z-10 rounded-md border bg-background px-3 py-2 text-xs text-foreground shadow-md"
        :style="{ left: tip.left + 'px', top: tip.top + 'px', width: tip.TW + 'px' }"
      >
        <div class="font-medium">{{ tip.title }}</div>
        <div class="mt-0.5">
          Total terinstal: <span class="font-semibold">{{ tip.total }} unit</span>
        </div>
        <div class="mt-0.5 text-muted-foreground">{{ tip.delta }}</div>
      </div>
    </div>
  </div>
</template>
