import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import Chart from 'chart.js/auto';

// Chart.js instances stay outside Alpine's reactive state.
Alpine.data('operationsCharts', initial => ({
 init() { this.$nextTick(() => this.draw(initial)); },
 draw(data) {
  this.dispose();
  const make=(canvas,labels,datasets,axisTitle,extra={}) => {
   new Chart(canvas,{type:'line',data:{labels,datasets},options:{responsive:true,maintainAspectRatio:false,animation:false,interaction:{mode:'index',intersect:false},scales:{x:{ticks:{maxTicksLimit:6}},y:{title:{display:true,text:axisTitle}},...extra},plugins:{legend:{position:'bottom'},tooltip:{enabled:true}}}});
  };
  make(this.$refs.biomass,data.biomass.labels,[{label:'Biomassa (kg)',data:data.biomass.values,borderColor:'#16816a',tension:0.2}],'kg');
  make(this.$refs.feeding,data.feeding.labels,[{label:'Pakan aktual (kg/hari)',data:data.feeding.values,borderColor:'#57534e',backgroundColor:'#d1fae5',fill:true}],'kg/hari');
  make(this.$refs.harvest,data.harvest.labels,[
   {label:'Maggot (kg)',data:data.harvest.maggot,borderColor:'#16816a',tension:0.2},
   {label:'Kasgot (kg)',data:data.harvest.kasgot,borderColor:'#d97706',tension:0.2}
  ],'kg');
 },
 dispose() { [this.$refs.biomass,this.$refs.feeding,this.$refs.harvest].filter(Boolean).forEach(canvas=>Chart.getChart(canvas)?.destroy()); },
 destroy() { this.dispose(); }
}));
Livewire.start();
