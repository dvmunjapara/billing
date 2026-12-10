<template>
  <div class="graph-container h-[300px]">
    <canvas id="graph" ref="graph" />
  </div>
</template>

<script setup>
import { Chart } from 'chart.js/auto'
import { ref, reactive, computed, onMounted, watchEffect, inject } from 'vue'
import { useCompanyStore } from '@/scripts/admin/stores/company'

const utils = inject('utils')

const props = defineProps({
  labels: {
    type: Array,
    require: true,
    default: Array,
  },
  values: {
    type: Array,
    require: true,
    default: Array,
  },
  invoices: {
    type: Array,
    require: true,
    default: Array,
  },
  expenses: {
    type: Array,
    require: true,
    default: Array,
  },
  receipts: {
    type: Array,
    require: true,
    default: Array,
  },
  income: {
    type: Array,
    require: true,
    default: Array,
  },
})

let myLineChart = null
const graph = ref(null)
const companyStore = useCompanyStore()
const defaultCurrency = computed(() => {
  return companyStore.selectedCompanyCurrency
})

watchEffect(() => {
  if (props.labels) {
    if (myLineChart) {
      myLineChart.reset()
      update()
    }
  }
})

onMounted(() => {
  let context = graph.value.getContext('2d')
  const styles = getComputedStyle(graph.value)
  const color = (role) => styles.getPropertyValue('--billing-' + role).trim()
  const axis = { ticks: { color: color('muted-foreground') }, grid: { color: color('border') } }
  let options = reactive({
    scales: { x: axis, y: axis },
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      tooltip: {
        enabled: true,
        callbacks: {
          label: function (context) {
            return utils.formatMoney(
              Math.round(context.parsed.y * 100),
              defaultCurrency.value
            )
          },
        },
      },
      legend: {
        display: false,
      },
    },
  })

  let data = reactive({
    labels: props.labels,
    datasets: [
      {
        label: 'Sales',
        fill: false,
        tension: 0.3,
        backgroundColor: color('card'),
        borderColor: color('foreground'),
        borderCapStyle: 'butt',
        borderDash: [],
        borderDashOffset: 0.0,
        borderJoinStyle: 'miter',
        pointBorderColor: color('foreground'),
        pointBackgroundColor: color('card'),
        pointBorderWidth: 1,
        pointHoverRadius: 5,
        pointHoverBackgroundColor: color('foreground'),
        pointHoverBorderColor: color('border'),
        pointHoverBorderWidth: 2,
        pointRadius: 4,
        pointHitRadius: 10,
        data: props.invoices.map((invoice) => invoice / 100),
      },
      {
        label: 'Receipts',
        fill: false,
        tension: 0.3,
        backgroundColor: color('card'),
        borderColor: color('chart-5'),
        borderCapStyle: 'butt',
        borderDash: [],
        borderDashOffset: 0.0,
        borderJoinStyle: 'miter',
        pointBorderColor: color('chart-5'),
        pointBackgroundColor: color('card'),
        pointBorderWidth: 1,
        pointHoverRadius: 5,
        pointHoverBackgroundColor: color('chart-5'),
        pointHoverBorderColor: color('border'),
        pointHoverBorderWidth: 2,
        pointRadius: 4,
        pointHitRadius: 10,
        data: props.receipts.map((receipt) => receipt / 100),
      },
      {
        label: 'Expenses',
        fill: false,
        tension: 0.3,
        backgroundColor: color('card'),
        borderColor: color('destructive'),
        borderCapStyle: 'butt',
        borderDash: [],
        borderDashOffset: 0.0,
        borderJoinStyle: 'miter',
        pointBorderColor: color('destructive'),
        pointBackgroundColor: color('card'),
        pointBorderWidth: 1,
        pointHoverRadius: 5,
        pointHoverBackgroundColor: color('destructive'),
        pointHoverBorderColor: color('border'),
        pointHoverBorderWidth: 2,
        pointRadius: 4,
        pointHitRadius: 10,
        data: props.expenses.map((expense) => expense / 100),
      },
      {
        label: 'Net Income',
        fill: false,
        tension: 0.3,
        backgroundColor: color('card'),
        borderColor: color('chart-2'),
        borderCapStyle: 'butt',
        borderDash: [],
        borderDashOffset: 0.0,
        borderJoinStyle: 'miter',
        pointBorderColor: color('chart-2'),
        pointBackgroundColor: color('card'),
        pointBorderWidth: 1,
        pointHoverRadius: 5,
        pointHoverBackgroundColor: color('chart-2'),
        pointHoverBorderColor: color('border'),
        pointHoverBorderWidth: 2,
        pointRadius: 4,
        pointHitRadius: 10,
        data: props.income.map((_i) => _i / 100),
      },
    ],
  })

  myLineChart = new Chart(context, {
    type: 'line',
    data: data,
    options: options,
  })
})

function update() {
  myLineChart.data.labels = props.labels
  myLineChart.data.datasets[0].data = props.invoices.map(
    (invoice) => invoice / 100
  )
  myLineChart.data.datasets[1].data = props.receipts.map(
    (receipt) => receipt / 100
  )
  myLineChart.data.datasets[2].data = props.expenses.map(
    (expense) => expense / 100
  )
  myLineChart.data.datasets[3].data = props.income.map((_i) => _i / 100)
  myLineChart.update('none')
}
</script>
