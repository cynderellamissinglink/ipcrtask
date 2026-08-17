<template>
  <div>
    <div class="list-toolbar">
      <span class="employee-count">{{ nodes.length }} item(s)</span>
      <div>
        <button @click="openAddCore">+ Add Core Function</button>
        <button style="background-color:#6c757d; margin-left:8px;" @click="loadTree">Refresh</button>
      </div>
    </div>

    <div style="border:1px solid #e3e5e8; border-radius:8px; padding:16px;">
      <div v-if="roots.length === 0" class="list-empty">No core functions yet. Click "Add Core Function" to start.</div>
      <div v-else class="dt-forest" ref="treeContainer"
        @mousedown="onDragStart"
        @mousemove="onDragMove"
        @mouseup="onDragEnd"
        @mouseleave="onDragEnd"
        style="cursor:grab; overflow:auto; max-height:520px;">
        <div v-for="root in roots" :key="root.id" class="dt-root-wrap">
          <svg class="dt-svg" ref="svgRefs"></svg>
          <div class="dt-root">
            <TreeNode :node="root" :children-map="childrenMap" :depth="0"
              @open-matrix="openMatrix" @add-child="openAddChild" @add-label="openAddLabel"
              @rename="openRename" @delete="openDelete" />
          </div>
        </div>
      </div>
    </div>

    <!-- Add/Rename dialog -->
    <div class="modal-overlay" :class="{ active: formDialog }">
      <div class="modal-box">
        <div class="modal-header"><p class="modal-title">{{ formTitle }}</p></div>
        <div class="modal-body">
          <label class="field-label">Name</label>
          <input v-model="formLabel" ref="formInput">
        </div>
        <div class="modal-footer between">
          <button class="secondary" @click="formDialog = false">Cancel</button>
          <button @click="submitForm">{{ formMode === 'delete' ? 'Delete' : (formMode === 'rename' ? 'Rename' : 'Add') }}</button>
        </div>
      </div>
    </div>

    <!-- Matrix modal -->
    <div class="modal-overlay" :class="{ active: matrixOpen }">
      <div class="modal-box wide">
        <div class="modal-header"><p class="modal-title">{{ matrixLabel }} — Matrix</p></div>
        <div class="modal-body">
          <div style="display:flex; align-items:center; gap:10px; margin-bottom:14px;">
            <label class="field-label" style="margin:0; white-space:nowrap;">Copy from existing</label>
            <select v-model="copyFromId" @change="copyFromExisting" style="margin:0; max-width:320px;">
              <option value="">— Start blank —</option>
              <option v-for="opt in copyableNodes" :key="opt.id" :value="opt.id">
                {{ opt.label }} ({{ opt.depth === 1 ? 'Function' : 'Sub-function' }})
              </option>
            </select>
          </div>
          <p style="margin:0 0 14px; color:#6d7076; font-size:13px;">Rated 1&ndash;5 against each standard. Values are mock/preview until saved.</p>
          <table class="matrix-modal-table" style="width:100%; border-collapse:collapse;">
            <thead>
              <tr>
                <th class="matrix-group-quality">Rating</th><th class="matrix-group-quality">Range</th><th class="matrix-group-quality">Quality Standard</th>
                <th class="matrix-group-efficiency">Rating</th><th class="matrix-group-efficiency">Range</th><th class="matrix-group-efficiency">Efficiency</th>
                <th class="matrix-group-time">Rating</th><th class="matrix-group-time">Range</th><th class="matrix-group-time">Time Standard</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="r in [5,4,3,2,1]" :key="r">
                <td class="matrix-rating">{{ r }}</td>
                <td class="matrix-range-inputs"><input v-model="matrixValues.quality[r].min" placeholder="Min"><span class="matrix-range-sep">—</span><input v-model="matrixValues.quality[r].max" placeholder="Max"></td>
                <td><textarea v-model="matrixValues.quality[r].description" class="matrix-description" placeholder="Enter quality standard..."></textarea></td>
                <td class="matrix-rating">{{ r }}</td>
                <td class="matrix-range-inputs"><input v-model="matrixValues.efficiency[r].min" placeholder="Min"><span class="matrix-range-sep">—</span><input v-model="matrixValues.efficiency[r].max" placeholder="Max"></td>
                <td><textarea v-model="matrixValues.efficiency[r].description" class="matrix-description" placeholder="Enter efficiency..."></textarea></td>
                <td class="matrix-rating">{{ r }}</td>
                <td class="matrix-range-inputs"><input v-model="matrixValues.time[r].min" placeholder="Min"><span class="matrix-range-sep">—</span><input v-model="matrixValues.time[r].max" placeholder="Max"></td>
                <td><textarea v-model="matrixValues.time[r].description" class="matrix-description" placeholder="Enter time standard..."></textarea></td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="modal-footer between">
          <button class="secondary" @click="matrixOpen = false">Close</button>
          <button @click="saveMatrix">Save</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue';
import api from '../api';
import TreeNode from '../components/TreeNode.vue';

const nodes = ref([]);
const treeContainer = ref(null);
const roots = computed(() => nodes.value.filter(n => !n.parent_id));
const childrenMap = computed(() => {
  const map = {};
  nodes.value.forEach(n => {
    if (n.parent_id) (map[n.parent_id] ||= []).push(n);
  });
  Object.values(map).forEach(list => list.sort((a, b) => a.sort_order - b.sort_order));
  return map;
});

// form dialog (add / rename / delete confirm)
const formDialog = ref(false);
const formTitle = ref('');
const formLabel = ref('');
const formMode = ref('add'); // add | rename | delete
const formTargetId = ref(null);
const formParentId = ref(null);
const formInput = ref(null);

// matrix modal
const matrixOpen = ref(false);
const matrixLabel = ref('');
const matrixTargetId = ref(null);
const copyableNodes = ref([]);
const copyFromId = ref('');

function blankMatrixValues() {
  const blank = {};
  [1, 2, 3, 4, 5].forEach(r => { blank[r] = { min: '', max: '', description: '' }; });
  return { quality: JSON.parse(JSON.stringify(blank)), efficiency: JSON.parse(JSON.stringify(blank)), time: JSON.parse(JSON.stringify(blank)) };
}
const matrixValues = ref(blankMatrixValues());

async function loadTree() {
  const { data } = await api.get('/matrix-nodes');
  nodes.value = data;
  await nextTick();
  requestAnimationFrame(() => drawAllConnectors());
  requestAnimationFrame(() => drawAllConnectors());
}

function scheduleConnectorRedraw() {
  requestAnimationFrame(() => drawAllConnectors());
}

function openAddCore() {
  formMode.value = 'add'; formParentId.value = null; formLabel.value = '';
  formTitle.value = 'Add core function'; formDialog.value = true;
  nextTick(() => formInput.value?.focus());
}
function openAddChild(parentId) {
  formMode.value = 'add'; formParentId.value = parentId; formLabel.value = '';
  formTitle.value = 'Add sub-item'; formDialog.value = true;
  nextTick(() => formInput.value?.focus());
}
function openAddLabel(node) {
  formMode.value = 'add-label'; formTargetId.value = node.id; formParentId.value = node.parent_id;
  formLabel.value = '';
  formTitle.value = 'Add function label'; formDialog.value = true;
  nextTick(() => formInput.value?.focus());
}
function openRename(node) {
  formMode.value = 'rename'; formTargetId.value = node.id; formLabel.value = node.label;
  formTitle.value = 'Rename'; formDialog.value = true;
  nextTick(() => formInput.value?.focus());
}
function openDelete(node) {
  formMode.value = 'delete'; formTargetId.value = node.id; formLabel.value = node.label;
  formTitle.value = `Delete "${node.label}"?`; formDialog.value = true;
}

async function submitForm() {
  if (formMode.value === 'add') {
    if (!formLabel.value.trim()) return;
    await api.post('/matrix-nodes', { label: formLabel.value, parent_id: formParentId.value });
  } else if (formMode.value === 'add-label') {
    if (!formLabel.value.trim()) return;
    const { data: newNode } = await api.post('/matrix-nodes', { label: formLabel.value, parent_id: formParentId.value, section_code: 'LABEL' });
    await api.put(`/matrix-nodes/${formTargetId.value}`, { parent_id: newNode.id });
  } else if (formMode.value === 'rename') {
    if (!formLabel.value.trim()) return;
    await api.put(`/matrix-nodes/${formTargetId.value}`, { label: formLabel.value });
  } else if (formMode.value === 'delete') {
    await api.delete(`/matrix-nodes/${formTargetId.value}`);
  }
  formDialog.value = false;
  await loadTree();
}

async function openMatrix(node) {
  matrixLabel.value = node.label;
  matrixTargetId.value = node.id;
  copyFromId.value = '';
  matrixValues.value = blankMatrixValues();
  matrixOpen.value = true;

  // Load this node's own saved standards, if any already exist.
  const { data } = await api.get(`/matrix-nodes/${node.id}/standards`);
  applyStandardsToForm(data);

  // Load the list of other nodes with matrices, for the "copy from" dropdown.
  const { data: list } = await api.get('/matrix-nodes/with-matrix');
  copyableNodes.value = list.sort((a, b) => {
    const getLevel = (id) => {
      let level = 0;
      let current = nodes.value.find(n => n.id === id);
      while (current && current.parent_id) {
        level++;
        current = nodes.value.find(n => n.id === current.parent_id);
      }
      return level;
    };
    const levelA = getLevel(a.id);
    const levelB = getLevel(b.id);
    // Group: depth 1 (functions) first, then depth 2+ (sub-functions and beyond)
    const groupA = levelA === 1 ? 0 : 1;
    const groupB = levelB === 1 ? 0 : 1;
    if (groupA !== groupB) return groupA - groupB;
    // Within same group, sort alphabetically
    const labelA = (a.label || '').trim().toLowerCase();
    const labelB = (b.label || '').trim().toLowerCase();
    if (labelA < labelB) return -1;
    if (labelA > labelB) return 1;
    return 0;
  });
}

function applyStandardsToForm(rows) {
  const next = blankMatrixValues();
  rows.forEach(row => {
    if (next[row.standard_type] && next[row.standard_type][row.rating]) {
      next[row.standard_type][row.rating] = {
        min: row.min_value || '',
        max: row.max_value || '',
        description: row.description || '',
      };
    }
  });
  matrixValues.value = next;
}

async function copyFromExisting() {
  if (!copyFromId.value) {
    matrixValues.value = blankMatrixValues();
    return;
  }
  const { data } = await api.get(`/matrix-nodes/${copyFromId.value}/standards`);
  applyStandardsToForm(data);
}

async function saveMatrix() {
  const rows = [];
  ['quality', 'efficiency', 'time'].forEach(type => {
    [1, 2, 3, 4, 5].forEach(r => {
      const cell = matrixValues.value[type][r];
      rows.push({ standard_type: type, rating: r, min_value: cell.min, max_value: cell.max, description: cell.description });
    });
  });
  await api.put(`/matrix-nodes/${matrixTargetId.value}/standards`, { rows });
  matrixOpen.value = false;
}

// Drag-to-scroll
let isDragging = false;
let dragStartX = 0;
let dragStartY = 0;
let scrollStartX = 0;
let scrollStartY = 0;

function onDragStart(e) {
  if (e.target.closest('button') || e.target.closest('select') || e.target.closest('input')) return;
  isDragging = true;
  dragStartX = e.clientX;
  dragStartY = e.clientY;
  const el = treeContainer.value;
  scrollStartX = el.scrollLeft;
  scrollStartY = el.scrollTop;
  el.style.cursor = 'grabbing';
}

function onDragMove(e) {
  if (!isDragging) return;
  e.preventDefault();
  const el = treeContainer.value;
  el.scrollLeft = scrollStartX - (e.clientX - dragStartX);
  el.scrollTop = scrollStartY - (e.clientY - dragStartY);
}

function onDragEnd() {
  if (!isDragging) return;
  isDragging = false;
  const el = treeContainer.value;
  if (el) el.style.cursor = 'grab';
}

// SVG connector drawing — direct port of drawAllConnectors()
function drawAllConnectors() {
  document.querySelectorAll('.dt-root-wrap').forEach((wrap) => {
    const svg = wrap.querySelector('.dt-svg');
    if (!svg) return;
    const wrapRect = wrap.getBoundingClientRect();
    svg.setAttribute('width', wrapRect.width);
    svg.setAttribute('height', wrapRect.height);
    svg.innerHTML = '';

    const cards = Array.from(wrap.querySelectorAll('.dt-card'));
    cards.forEach((parentCard) => {
      const parentKey = parentCard.getAttribute('data-key');
      if (!parentKey) return;
      const childCards = cards.filter(c => c.getAttribute('data-parent-key') === parentKey);
      if (childCards.length === 0) return;

      const pRect = parentCard.getBoundingClientRect();
      const px = pRect.right - wrapRect.left;
      const py = pRect.top + pRect.height / 2 - wrapRect.top;

      childCards.forEach((childCard) => {
        const cRect = childCard.getBoundingClientRect();
        const cx = cRect.left - wrapRect.left;
        const cy = cRect.top + cRect.height / 2 - wrapRect.top;
        const midX = px + (cx - px) / 2;

        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        path.setAttribute('d', `M ${px} ${py} L ${midX} ${py} L ${midX} ${cy} L ${cx} ${cy}`);
        path.setAttribute('stroke', '#c7c9cf');
        path.setAttribute('stroke-width', '2');
        path.setAttribute('fill', 'none');
        svg.appendChild(path);
      });
    });
  });
}

window.addEventListener('resize', scheduleConnectorRedraw);
onMounted(() => {
  loadTree();
  scheduleConnectorRedraw();
  treeContainer.value?.addEventListener('scroll', scheduleConnectorRedraw);
});
onUnmounted(() => {
  window.removeEventListener('resize', scheduleConnectorRedraw);
  treeContainer.value?.removeEventListener('scroll', scheduleConnectorRedraw);
});
</script>