<template>
  <div class="quadro-container" 
       :class="[cursorAtual, { 
         'bloquear-selecao': ligacaoEmProgresso || isPanning || desenhoAtual || draggedNode || espacoPressionado,
         'modo-caneta': modoCaneta || modoBorracha,
         'modo-pan': espacoPressionado 
       }]"
       @mousemove="onMouseMoveGlobal" 
       @mouseup="onMouseUpGlobal"
       @mousedown="onContainerMouseDown"
       @wheel.prevent="onWheel"
       style="width: 100vw; height: 100vh; background: #2c3e50; position: relative; overflow: hidden;">
    
        <!-- texto no canto inferior esquerdo-->
    
      <div style="position: absolute; bottom: 10px; left: 10px; color: white; font-size: 0.8em; z-index: 9999; opacity:50%">
        <span>Talvez algumas alterações demorem aparecer, em caso de travamento ou bug, tente F5</span>
      </div>
    

    <!-- OVERLAY E SIDEBAR DO HISTÓRICO -->
    <div v-if="mostrarSidebar" class="overlay" @click="mostrarSidebar = false"></div>
    <div class="side-panel" :class="{ 'open': mostrarSidebar }">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h2 style="margin:0; font-size:1.2em;">📚 Meus Mapas</h2>
        <button @click="mostrarSidebar = false" style="background:transparent; border:none; color:white; font-size:1.5em; cursor:pointer;">&times;</button>
      </div>

      <button @click="criarNovoMapa" class="btn-ui" style="width:100%; margin-bottom:20px; background:#2ecc71; border-color:#27ae60;">+ Criar Novo Mapa</button>

      <div style="flex-grow:1; overflow-y:auto; display:flex; flex-direction:column; gap:10px; padding-right: 5px;">
        <div v-for="mapa in historicoMapas" :key="mapa.codigo" class="historico-item">
          <div style="cursor:pointer; flex-grow:1;" @click="irParaMapa(mapa.codigo)">
            <div style="font-weight:bold; color: #3498db;">
              Quadro {{ mapa.codigo }} 
              <span v-if="mapa.codigo === codigoQuadro" style="font-size: 0.7em; background: #f39c12; color: white; padding: 2px 5px; border-radius: 3px; margin-left: 5px;">Atual</span>
            </div>
            <div style="font-size:0.8em; color:#bdc3c7;">Acessado: {{ mapa.data }}</div>
          </div>
          
          
          <div style="display: flex; gap: 5px;">
            <button @click="removerDoHistorico(mapa.codigo)" style="background:transparent; border:none; color:#f39c12; cursor:pointer; font-size: 1.2em;" title="Ocultar do meu histórico (Mantém no servidor)">👁️‍🗨️</button>
            <button @click="deletarMapa(mapa.codigo)" style="background:transparent; border:none; color:#e74c3c; cursor:pointer; font-size: 1.2em;" title="Apagar definitivamente do servidor">🗑️</button>
          </div>
        </div>
        
        <div v-if="historicoMapas.length === 0" style="text-align:center; color:#7f8c8d; margin-top:20px;">
          Nenhum mapa salvo no histórico.
        </div>
      </div>
    </div>

    <!-- TOOLBAR PRINCIPAL -->
    <div class="toolbar" @mousedown.stop style="position: absolute; top: 20px; left: 20px; z-index: 999; display: flex; gap: 10px;">
      <button @click="mostrarSidebar = true" class="btn-ui" style="background: #34495e; border-color: #2c3e50;">☰ Menu</button>
      <button @click="criarNode" class="btn-ui">+ Nova Nota</button>
      <button @click="LimparTela" class="btn-ui btn-danger">Limpar 🗑️</button>
      <div style="background: rgba(0,0,0,0.5); color: white; padding: 10px; border-radius: 5px; display: flex; align-items: center; font-family: monospace;">
        /q/{{ codigoQuadro }}
      </div>
    </div>

    <!-- PAINEL DE FERRAMENTAS INFERIOR -->
    <div class="tools-panel" @mousedown.stop style="position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%); z-index: 999; display: flex; gap: 10px; background: #1a252f; padding: 10px; border-radius: 10px; box-shadow: 0px 5px 15px rgba(0,0,0,0.5);">
      <button @click="toggleCaneta" :class="{'ativo': modoCaneta}" class="btn-tool">✏️ Caneta</button>
      <button @click="toggleBorracha" :class="{'ativo': modoBorracha}" class="btn-tool">🧼 Borracha</button>
      
      <input v-if="modoCaneta" type="color" v-model="corCaneta" style="height: 35px; width: 35px; cursor: pointer; border: none; background: transparent;">
      <div style="width: 1px; background: #34495e; margin: 0 10px;"></div>
      <span style="color: white; font-weight: bold; align-self: center;">Zoom: {{ Math.round(zoom * 100) }}%</span>
      <button @click="resetarCamera" class="btn-tool">Recentralizar</button>
    </div>

    <!-- ÁREA DO QUADRO (SVG e Nodes) -->
    <div class="board" :style="{ 
          transform: `translate(${pan.x}px, ${pan.y}px) scale(${zoom})`, 
          transformOrigin: '0 0',
          position: 'absolute', top: 0, left: 0, width: '100%', height: '100%' 
      }">

      <svg style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; overflow: visible;">
        <g v-for="desenho in desenhos" :key="desenho.id"
           style="pointer-events: stroke; cursor: pointer;"
           @mousedown.stop.prevent="interagirComDesenho(desenho.id)"
           @mouseenter="hoverDesenho = desenho.id"
           @mouseleave="hoverDesenho = null">
          <polyline :points="formatarPontos(desenho.points)"
                    fill="none" stroke="transparent" stroke-width="20" stroke-linecap="round" stroke-linejoin="round" />
          <polyline :points="formatarPontos(desenho.points)"
                    fill="none" 
                    :stroke="(hoverDesenho === desenho.id && modoBorracha) ? '#e74c3c' : desenho.cor" 
                    stroke-width="4" stroke-linecap="round" stroke-linejoin="round" 
                    style="transition: stroke 0.2s ease;" />
        </g>
        <polyline v-if="desenhoAtual"
                  :points="formatarPontos(desenhoAtual.points)"
                  fill="none" :stroke="corCaneta" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />

        <g v-for="edge in edges" :key="edge.id"
           style="pointer-events: stroke; cursor: grab;"
           @mousedown.stop.prevent="pegarCaboExistente(edge, $event)"
           @mouseenter="hoverEdge = edge.id"
           @mouseleave="hoverEdge = null">
          <path :d="calcularCaminhoCurvo(edge.source_id, edge.source_port, edge.target_id, edge.target_port)" fill="none" stroke="transparent" stroke-width="20" stroke-linecap="round" />
          <path :d="calcularCaminhoCurvo(edge.source_id, edge.source_port, edge.target_id, edge.target_port)" fill="none" :stroke="hoverEdge === edge.id ? '#e74c3c' : '#ecf0f1'" :stroke-width="hoverEdge === edge.id ? 5 : 3" stroke-linecap="round" style="transition: stroke 0.2s ease, stroke-width 0.2s ease;" />
        </g>
        <path v-if="ligacaoEmProgresso" :d="calcularCaminhoEmProgresso()" fill="none" stroke="#f39c12" stroke-width="3" stroke-dasharray="5,5" stroke-linecap="round" />
      </svg>

      <div v-for="node in nodes" :key="node.id" 
           class="node-wrapper"
           :class="{ 'selecionado': nodeSelecionado === node.id }"
           @mousedown.stop="e => e.button === 1 ? iniciarPan(e) : selecionarNode(node)" 
           :style="{ 
              left: node.x + 'px', 
              top: node.y + 'px', 
              zIndex: node.zIndex || 1,
              position: 'absolute'
           }">
        
        <div class="conexao-ponto top" @mousedown.stop.prevent="iniciarLigacao(node.id, 'top', $event)" @mouseup.stop.prevent="finalizarLigacao(node.id, 'top')"></div>
        <div class="conexao-ponto right" @mousedown.stop.prevent="iniciarLigacao(node.id, 'right', $event)" @mouseup.stop.prevent="finalizarLigacao(node.id, 'right')"></div>
        <div class="conexao-ponto bottom" @mousedown.stop.prevent="iniciarLigacao(node.id, 'bottom', $event)" @mouseup.stop.prevent="finalizarLigacao(node.id, 'bottom')"></div>
        <div class="conexao-ponto left" @mousedown.stop.prevent="iniciarLigacao(node.id, 'left', $event)" @mouseup.stop.prevent="finalizarLigacao(node.id, 'left')"></div>

        <div class="post-it"
             :id="'node-' + node.id"
             :style="{ 
                width: node.largura ? node.largura + 'px' : '200px', 
                height: node.altura ? node.altura + 'px' : '150px',
                backgroundColor: node.cor || '#f1c40f',
                color: corDoTexto(node.cor || '#f1c40f'),
             }">
          <div class="top-bar">
            <div class="drag-handle" @mousedown.stop.prevent="e => e.button === 1 ? iniciarPan(e) : startDrag(e, node)">⠿ Mover</div>
            <button class="delete-btn" @click.stop="deletarNode(node.id)">✕</button>
          </div>
          <input type="text" v-model="node.titulo" @change="atualizarNode(node)" class="post-it-titulo" placeholder="Título..." />
          <input type="color" v-model="node.cor" @change="atualizarNode(node)" class="post-it-cor" style="width: 100%; height: 30px; border: none; margin-bottom: 5px; cursor: pointer; background: transparent;" />
          <textarea v-model="node.conteudo" @change="atualizarNode(node)" class="post-it-conteudo" placeholder="Escreva a sua ideia..."></textarea>
        </div>
      </div>

    </div>
  </div>
</template>






<script setup>
import { ref, onMounted, onUnmounted, nextTick, computed } from 'vue';
import axios from 'axios';

// Proteção SSR: Pega o código da URL apenas se estiver no navegador
const codigoQuadro = typeof window !== 'undefined' ? window.location.pathname.split('/').pop() : '';


const mostrarSidebar = ref(false);
const historicoMapas = ref([]);

const atualizarHistorico = () => {
  if (!codigoQuadro) return;
  
  let historico = JSON.parse(localStorage.getItem('mapmaker_historico') || '[]');
  
 
  historico = historico.filter(m => m.codigo !== codigoQuadro);
  
  
  historico.unshift({
    codigo: codigoQuadro,
    data: new Date().toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute:'2-digit' })
  });
  
  
  localStorage.setItem('mapmaker_historico', JSON.stringify(historico));
  historicoMapas.value = historico;
};

const removerDoHistorico = (codigo) => {
  let historico = JSON.parse(localStorage.getItem('mapmaker_historico') || '[]');
  historico = historico.filter(m => m.codigo !== codigo);
  localStorage.setItem('mapmaker_historico', JSON.stringify(historico));
  historicoMapas.value = historico;
};


const deletarMapa = async (codigo) => {
  const confirmacao = confirm(`ATENÇÃO: Tem certeza que deseja APAGAR DEFINITIVAMENTE o mapa "${codigo}" e todo o seu conteúdo do servidor? Esta ação é irreversível.`);
  
  if (confirmacao) {
    try {
  
      await axios.delete(`/quadro/apagar/${codigo}`);
      
     
      removerDoHistorico(codigo);
      
      
      if (codigo === codigoQuadro) {
        window.location.href = '/';
      }
    } catch (error) {
      console.error("Erro ao deletar mapa", error);
      alert("Ocorreu um erro ao tentar apagar o mapa do servidor.");
    }
  }
};



const criarNovoMapa = () => { window.location.href = `/`; };
const irParaMapa = (codigo) => { window.location.href = `/q/${codigo}`; };
// --------------------------------------------------

const nodes = ref([]);
const edges = ref([]); 
const desenhos = ref([]); 
let zIndexGlobal = 1;
let resizeObserver = null;
let resizeTimeout = null; 

const zoom = ref(1);
const pan = ref({ x: 0, y: 0 });
const isPanning = ref(false);
const startPan = { x: 0, y: 0 };
const espacoPressionado = ref(false);

const modoCaneta = ref(false);
const modoBorracha = ref(false);
const corCaneta = ref('#3498db');
const desenhoAtual = ref(null);
const hoverDesenho = ref(null);

const nodeSelecionado = ref(null);
const ligacaoEmProgresso = ref(null); 
const hoverEdge = ref(null); 
let draggedNode = null;
let offset = { x: 0, y: 0 };

const toggleCaneta = () => { modoCaneta.value = !modoCaneta.value; if (modoCaneta.value) modoBorracha.value = false; };
const toggleBorracha = () => { modoBorracha.value = !modoBorracha.value; if (modoBorracha.value) modoCaneta.value = false; };

const cursorAtual = computed(() => {
  if (espacoPressionado.value || isPanning.value) return isPanning.value ? 'cursor-grabbing' : 'cursor-grab';
  if (modoBorracha.value) return 'cursor-pointer'; 
  if (modoCaneta.value || ligacaoEmProgresso.value) return 'cursor-crosshair';
  return 'cursor-default';
});

const getPosicaoMundo = (clientX, clientY) => ({ x: (clientX - pan.value.x) / zoom.value, y: (clientY - pan.value.y) / zoom.value });

const onWheel = (e) => {
  const fatorZoom = e.deltaY > 0 ? 0.9 : 1.1; 
  const novoZoom = Math.min(Math.max(zoom.value * fatorZoom, 0.2), 3); 
  pan.value.x = e.clientX - (e.clientX - pan.value.x) * (novoZoom / zoom.value);
  pan.value.y = e.clientY - (e.clientY - pan.value.y) * (novoZoom / zoom.value);
  zoom.value = novoZoom;
};

const resetarCamera = () => { zoom.value = 1; pan.value = { x: 0, y: 0 }; };

const iniciarPan = (e) => { isPanning.value = true; startPan.x = e.clientX - pan.value.x; startPan.y = e.clientY - pan.value.y; };

const onContainerMouseDown = (e) => {
 
  if (mostrarSidebar.value) return; 

  if (e.button === 1 || espacoPressionado.value) { iniciarPan(e); return; }
  if (modoCaneta.value && e.button === 0) {
    desenhoAtual.value = { id: 'temp_draw_' + Date.now(), cor: corCaneta.value, points: [getPosicaoMundo(e.clientX, e.clientY)] };
    return;
  }
  nodeSelecionado.value = null; 
};

const onMouseMoveGlobal = (e) => {
  if (isPanning.value) { pan.value.x = e.clientX - startPan.x; pan.value.y = e.clientY - startPan.y; return; }
  if (desenhoAtual.value) { desenhoAtual.value.points.push(getPosicaoMundo(e.clientX, e.clientY)); return; }
  if (draggedNode) { draggedNode.x = (e.clientX - offset.x - pan.value.x) / zoom.value; draggedNode.y = (e.clientY - offset.y - pan.value.y) / zoom.value; }
  if (ligacaoEmProgresso.value) { ligacaoEmProgresso.value.mouseX = getPosicaoMundo(e.clientX, e.clientY).x; ligacaoEmProgresso.value.mouseY = getPosicaoMundo(e.clientX, e.clientY).y; }
};

const onMouseUpGlobal = () => {
  isPanning.value = false;
  if (draggedNode) { atualizarNode(draggedNode); draggedNode = null; }
  
  if (desenhoAtual.value) {
    const novoDesenho = desenhoAtual.value;
    desenhos.value.push(novoDesenho);
    desenhoAtual.value = null;

    const payloadDesenho = { cor: novoDesenho.cor, points: JSON.stringify(novoDesenho.points) };

    axios.post(`/quadro/${codigoQuadro}/desenho`, payloadDesenho).then(resposta => {
      if (resposta.data.desenho?.id) { 
        const d = desenhos.value.find(x => x.id === novoDesenho.id); 
        if (d) d.id = resposta.data.desenho.id; 
      }
    }).catch((err) => {
        console.error(err);
        desenhos.value = desenhos.value.filter(x => x.id !== novoDesenho.id);
    });
  }
  if (ligacaoEmProgresso.value) ligacaoEmProgresso.value = null;
};

const interagirComDesenho = async (id) => {
  if (!modoBorracha.value || String(id).startsWith('temp_')) return;
  desenhos.value = desenhos.value.filter(d => d.id !== id);
  hoverDesenho.value = null;
  try { await axios.delete(`/quadro/desenho/${id}`); } catch (error) { carregarDados(); }
};

const formatarPontos = (points) => {
  if (!points || !Array.isArray(points)) return '';
  return points.map(p => `${p.x},${p.y}`).join(' ');
};

const onKeyDown = (e) => { if (e.code === 'Space' && e.target.tagName !== 'INPUT' && e.target.tagName !== 'TEXTAREA') espacoPressionado.value = true; };
const onKeyUp = (e) => { if (e.code === 'Space') espacoPressionado.value = false; };

onMounted(() => {
  if (typeof window !== 'undefined') {
    window.addEventListener('keydown', onKeyDown);
    window.addEventListener('keyup', onKeyUp);
    atualizarHistorico(); 
    carregarDados();      
  }
});

onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('keydown', onKeyDown);
    window.removeEventListener('keyup', onKeyUp);
    if (resizeObserver) resizeObserver.disconnect();
  }
});

const startDrag = (event, node) => {
  selecionarNode(node); draggedNode = node;
  offset.x = event.clientX - (node.x * zoom.value + pan.value.x);
  offset.y = event.clientY - (node.y * zoom.value + pan.value.y);
};

const LimparTela = async () => {
  if (confirm("Tem certeza que deseja limpar o quadro? Esta ação não pode ser desfeita.")) {
    try {
      await axios.post(`/quadro/${codigoQuadro}/limpar`); 
      nodes.value = []; edges.value = []; desenhos.value = [];
    } catch (error) { console.error(error); }
  }
};

const getPosicaoPorta = (nodeId, port) => {
  const node = nodes.value.find(n => n.id == nodeId); if (!node) return { x: 0, y: 0 };
  const w = node.largura || 200; const h = node.altura || 150;
  switch(port) {
    case 'top': return { x: node.x + w/2, y: node.y }; case 'bottom': return { x: node.x + w/2, y: node.y + h };
    case 'left': return { x: node.x, y: node.y + h/2 }; case 'right': return { x: node.x + w, y: node.y + h/2 }; default: return { x: node.x, y: node.y };
  }
};

const desenharCurva = (x1, y1, p1, x2, y2, p2) => {
  const c = 80; let cx1 = x1, cy1 = y1, cx2 = x2, cy2 = y2;
  if (p1 === 'top') cy1 -= c; if (p1 === 'bottom') cy1 += c; if (p1 === 'left') cx1 -= c; if (p1 === 'right') cx1 += c;
  if (p2 === 'top') cy2 -= c; if (p2 === 'bottom') cy2 += c; if (p2 === 'left') cx2 -= c; if (p2 === 'right') cx2 += c;
  return `M ${x1} ${y1} C ${cx1} ${cy1}, ${cx2} ${cy2}, ${x2} ${y2}`;
};

const calcularCaminhoCurvo = (sourceId, sourcePort, targetId, targetPort) => desenharCurva(getPosicaoPorta(sourceId, sourcePort).x, getPosicaoPorta(sourceId, sourcePort).y, sourcePort, getPosicaoPorta(targetId, targetPort).x, getPosicaoPorta(targetId, targetPort).y, targetPort);
const calcularCaminhoEmProgresso = () => desenharCurva(getPosicaoPorta(ligacaoEmProgresso.value.sourceId, ligacaoEmProgresso.value.sourcePort).x, getPosicaoPorta(ligacaoEmProgresso.value.sourceId, ligacaoEmProgresso.value.sourcePort).y, ligacaoEmProgresso.value.sourcePort, ligacaoEmProgresso.value.mouseX || 0, ligacaoEmProgresso.value.mouseY || 0, null);

const iniciarLigacao = (nodeId, port, event) => ligacaoEmProgresso.value = { sourceId: nodeId, sourcePort: port, mouseX: getPosicaoMundo(event.clientX, event.clientY).x, mouseY: getPosicaoMundo(event.clientX, event.clientY).y };

const finalizarLigacao = async (nodeId, port) => {
  if (ligacaoEmProgresso.value && ligacaoEmProgresso.value.sourceId !== nodeId) {
    const novaEdge = { id: 'temp_edge_' + Date.now(), source_id: ligacaoEmProgresso.value.sourceId, source_port: ligacaoEmProgresso.value.sourcePort, target_id: nodeId, target_port: port };
    edges.value.push(novaEdge);
    try {
      const resposta = await axios.post(`/quadro/${codigoQuadro}/edge`, novaEdge);
      if (resposta.data.edge?.id) edges.value.find(e => e.id === novaEdge.id).id = resposta.data.edge.id;
    } catch (error) { edges.value = edges.value.filter(e => e.id !== novaEdge.id); }
  }
  ligacaoEmProgresso.value = null; 
};

const deletarEdge = async (edgeId) => {
  if (String(edgeId).startsWith('temp_')) return; 
  edges.value = edges.value.filter(e => e.id !== edgeId); hoverEdge.value = null;
  try { await axios.delete(`/quadro/edge/${edgeId}`); } catch (error) { carregarDados(); }
};

const pegarCaboExistente = (edge, event) => {
  deletarEdge(edge.id);
  ligacaoEmProgresso.value = { sourceId: edge.source_id, sourcePort: edge.source_port, mouseX: getPosicaoMundo(event.clientX, event.clientY).x, mouseY: getPosicaoMundo(event.clientX, event.clientY).y };
};

const selecionarNode = (node) => {
  if (modoCaneta.value || modoBorracha.value || espacoPressionado.value) return;
  nodeSelecionado.value = node.id; node.zIndex = ++zIndexGlobal;
};


const setupResizeObserver = () => {
  if (resizeObserver) resizeObserver.disconnect();
  resizeObserver = new ResizeObserver((entries) => {
    for (let entry of entries) {
      const node = nodes.value.find(n => n.id == entry.target.id.replace('node-', ''));
      if (node && (node.largura !== entry.target.offsetWidth || node.altura !== entry.target.offsetHeight)) {
         node.largura = entry.target.offsetWidth; node.altura = entry.target.offsetHeight;
         if (!draggedNode && !String(node.id).startsWith('temp_')) {
           clearTimeout(resizeTimeout); resizeTimeout = setTimeout(() => atualizarNode(node), 500); 
         }
      }
    }
  });
  document.querySelectorAll('.post-it').forEach(el => resizeObserver.observe(el));
};

const corDoTexto = (hexCor) => {
  if (!hexCor) return '#000000'; // Prevenção de erro
  
  const hex = hexCor.replace('#', '');
  
  const r = parseInt(hex.substring(0, 2), 16);
  const g = parseInt(hex.substring(2, 4), 16);
  const b = parseInt(hex.substring(4, 6), 16);
  
  const luminosidade = ((r * 299) + (g * 587) + (b * 114)) / 1000;
  
  return luminosidade > 128 ? '#000000' : '#ffffff';
};

const carregarDados = async () => {
  try {
      const response = await axios.get(`/quadro/${codigoQuadro}/dados`);
      
      
      nodes.value = response.data.nodes.map(n => ({...n, uid: n.id})); 
      
      edges.value = response.data.edges || []; 
      
      desenhos.value = response.data.desenhos ? response.data.desenhos.map(d => ({ 
          ...d, 
          points: typeof d.points === 'string' ? JSON.parse(d.points) : d.points 
      })) : [];

      nextTick(() => { setupResizeObserver(); });
  } catch (e) { console.error("Erro ao carregar dados", e); }
};

const criarNode = async () => {
  const idTemporario = 'temp_' + Date.now();
  const novoNode = {
    id: idTemporario, 
    uid: idTemporario, 
    titulo: "Nova Ideia", 
    conteudo: "Clique para editar...", 
    cor: "#f1c40f",
    x: (-pan.value.x + window.innerWidth / 2) / zoom.value, 
    y: (-pan.value.y + window.innerHeight / 2) / zoom.value, 
    largura: 200, 
    altura: 150, 
    zIndex: ++zIndexGlobal
  };
  nodes.value.push(novoNode); nextTick(() => { setupResizeObserver(); });
  try {
    const resposta = await axios.post(`/quadro/${codigoQuadro}/node`, novoNode);
    if (resposta.data.node?.id) { 
        const nodeEncontrado = nodes.value.find(n => n.id === idTemporario); 
        if(nodeEncontrado) nodeEncontrado.id = resposta.data.node.id; 
        nextTick(() => { setupResizeObserver(); }); 
    }
  } catch (error) { 
      nodes.value = nodes.value.filter(n => n.id !== idTemporario); 
  }
};

const atualizarNode = async (node) => { if (String(node.id).startsWith('temp_')) return; try { await axios.put(`/quadro/node/${node.id}`, node); } catch (error) {} };
const deletarNode = async (nodeId) => { nodes.value = nodes.value.filter(n => n.id !== nodeId); edges.value = edges.value.filter(e => e.source_id !== nodeId && e.target_id !== nodeId); try { await axios.delete(`/quadro/node/${nodeId}`); } catch (error) { carregarDados(); } };
</script>

<style scoped>
/* --- ESTILOS DA SIDEBAR --- */
.overlay { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(0,0,0,0.6); z-index: 99998; backdrop-filter: blur(2px); }
.side-panel { position: fixed; top: 0; left: 0; width: 320px; height: 100vh; background: #1a252f; z-index: 99999; transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1); box-shadow: 5px 0 25px rgba(0,0,0,0.5); display: flex; flex-direction: column; padding: 20px; color: white; transform: translateX(-100%); }
.side-panel.open { transform: translateX(0); }
.historico-item { background: #2c3e50; padding: 12px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; transition: all 0.2s; border: 1px solid transparent; }
.historico-item:hover { background: #34495e; border-color: #3498db; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(0,0,0,0.2); }

/* --- ESTILOS DO QUADRO --- */
.cursor-grab { cursor: grab !important; }
.cursor-grabbing { cursor: grabbing !important; }
.cursor-crosshair { cursor: crosshair !important; }
.cursor-pointer { cursor: pointer !important; }
.cursor-default { cursor: default; }

.bloquear-selecao, .bloquear-selecao * { user-select: none !important; }
.modo-caneta .node-wrapper, .modo-pan .node-wrapper { pointer-events: none !important; }

.btn-ui { padding: 10px 15px; cursor: pointer; font-weight: bold; border-radius: 5px; background: #5e90ad; color: white; border: solid 2px #CADACA; box-shadow: 2px 2px 5px rgba(0,0,0,0.3); transition: background 0.3s ease; }
.btn-ui:hover { background: #4a758f; }
.btn-danger { background: #000103; }
.btn-danger:hover { background: #e74c3c; }

.btn-tool { padding: 8px 12px; cursor: pointer; border-radius: 5px; background: #2c3e50; color: #bdc3c7; border: 1px solid #34495e; font-weight: bold; transition: all 0.2s; }
.btn-tool:hover { background: #34495e; color: white; }
.btn-tool.ativo { background: #f39c12; color: white; border-color: #f39c12; }

.node-wrapper { position: absolute; }
.post-it { padding: 10px; border-radius: 5px; box-shadow: 2px 2px 10px rgba(0,0,0,0.3); display: flex; flex-direction: column; box-sizing: border-box; resize: both; overflow: hidden; min-width: 200px; min-height: 150px; border: 2px solid transparent; transition: box-shadow 0.2s; }
.node-wrapper.selecionado .post-it { box-shadow: 0px 0px 0px 3px rgba(52, 152, 219, 0.6), 5px 5px 15px rgba(0,0,0,0.4); }

.conexao-ponto { position: absolute; width: 14px; height: 14px; background: #3498db; border: 2px solid white; border-radius: 50%; cursor: crosshair; opacity: 0; transition: opacity 0.2s, transform 0.1s; z-index: 10; }
.node-wrapper:hover .conexao-ponto, .node-wrapper.selecionado .conexao-ponto { opacity: 1; }
.conexao-ponto:hover { transform: scale(1.5); background: #f1c40f; }
.conexao-ponto.top { top: -7px; left: calc(50% - 7px); }
.conexao-ponto.bottom { bottom: -7px; left: calc(50% - 7px); }
.conexao-ponto.left { top: calc(50% - 7px); left: -7px; }
.conexao-ponto.right { top: calc(50% - 7px); right: -7px; }

.top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px; }
.drag-handle { background: rgba(0,0,0,0.15); color: inherit; font-size: 0.75em; text-align: center; cursor: grab; padding: 2px 10px; border-radius: 3px; flex-grow: 1; margin-right: 5px; }
.drag-handle:active { cursor: grabbing; }
.delete-btn { background: transparent; border: none; color: inherit; opacity: 0.7; cursor: pointer; font-weight: bold; font-size: 1em; }
.delete-btn:hover { opacity: 1; color: #e74c3c; }
.post-it-titulo { font-weight: bold; border: none; background: transparent; border-bottom: 1px solid rgba(128,128,128,0.3); margin-bottom: 5px; outline: none; font-size: 1em; color: inherit; width: 100%; }
.post-it-conteudo { border: none; background: transparent; outline: none; font-size: 0.85em; color: inherit; font-family: inherit; flex-grow: 1; resize: none; width: 100%; }
::placeholder { color: inherit; opacity: 0.6; }
.post-it-titulo:focus, .post-it-conteudo:focus { background: rgba(128,128,128,0.1); }
textarea::-webkit-resizer { display: none; }
</style>