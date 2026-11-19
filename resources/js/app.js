import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import Chart from 'chart.js/auto';

const recoveryUrl = document.body.dataset.sessionRecoveryUrl;
let recoveringSession = false;
function recoverSession() {
 if (!recoveryUrl || recoveringSession) return;
 recoveringSession = true;
 window.location.replace(recoveryUrl);
}

// Only a public account identifier is shared; the server resolves the current session.
if (typeof BroadcastChannel !== 'undefined') {
 const channel = new BroadcastChannel('maggot-account-context');
 const context = document.body.dataset.accountContext;
 channel.onmessage = ({ data }) => {
  if (data?.type === 'account-context' && typeof data.context === 'string' && data.context !== context) recoverSession();
 };
 channel.postMessage({ type: 'account-context', context });
}

Livewire.interceptRequest(({ onError, onRedirect }) => {
 onRedirect(({ url, preventDefault }) => {
  const destination = new URL(url, window.location.href);
  if (destination.origin === window.location.origin && destination.pathname === '/login') {
   preventDefault();
   recoverSession();
  }
 });
 onError(({ response, body, preventDefault }) => {
  let sessionChanged = false;
  if (response.status === 409) {
   try { sessionChanged = JSON.parse(body).code === 'SESSION_CHANGED'; } catch { /* Other conflicts keep normal error handling. */ }
  }
  if (recoveryUrl && (sessionChanged || response.status === 419 || response.status === 401)) {
   preventDefault();
   recoverSession();
  }
 });
});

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
