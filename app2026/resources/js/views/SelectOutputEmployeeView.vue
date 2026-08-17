<template>
  <div>
    <div class="list-toolbar">
      <span class="employee-count">Select functions per employee</span>
    </div>

    <div class="select-output-section">
      <div class="select-output-header">
        <h3>Select Output</h3>
        <div class="select-output-controls">
          <label class="field-label">Employee</label>
          <div class="custom-select">
            <select v-model="selectedEmployeeId" @change="onEmployeeChange">
              <option value="">Select employee</option>
              <option v-for="emp in workers" :key="emp.id" :value="emp.id">
                {{ emp.full_name }}
              </option>
            </select>
            <span class="select-arrow">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </span>
          </div>
        </div>
      </div>

      <div v-if="!selectedEmployeeId" class="list-empty">
        Select an employee to choose their functions.
      </div>
      <div v-else-if="matrixNodes.length === 0" class="list-empty">
        No matrix nodes available.
      </div>
      <div v-else class="select-output-tree" ref="treeContainer"
        @mousedown="onDragStart"
        @mousemove="onDragMove"
        @mouseup="onDragEnd"
        @mouseleave="onDragEnd"
      >
        <div v-for="root in matrixRoots" :key="root.id" class="dt-root-wrap">
          <svg class="dt-svg"></svg>
          <div class="dt-root">
            <TreeNodeCheckbox
              :node="root"
              :children-map="matrixChildrenMap"
              :checked-set="selectedNodeIds"
              :depth="0"
              @toggle="toggleNode"
            />
          </div>
        </div>
        <div class="select-output-footer">
          <span class="selected-count">{{ selectedNodeIds.size }} function(s) selected</span>
          <button @click="saveSelections" :disabled="!selectedEmployeeId">Save Selections</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, nextTick } from 'vue';
import api from '../api';
import TreeNodeCheckbox from '../components/TreeNodeCheckbox.vue';

const workers = ref([]);
const matrixNodes = ref([]);
const selectedEmployeeId = ref('');
const selectedNodeIds = ref(new Set());
const treeContainer = ref(null);

const matrixRoots = computed(() => matrixNodes.value.filter(n => !n.parent_id));
const matrixChildrenMap = computed(() => {
  const map = {};
  matrixNodes.value.forEach(n => {
    if (n.parent_id) (map[n.parent_id] ||= []).push(n);
  });
  return map;
});

async function loadWorkers() {
  const { data } = await api.get('/employees');
  workers.value = data;
}

async function loadMatrixNodes() {
  const { data } = await api.get('/matrix-nodes');
  matrixNodes.value = data;
}

async function onEmployeeChange() {
  selectedNodeIds.value = new Set();
  if (!selectedEmployeeId.value) return;
  const { data } = await api.get(`/employees/${selectedEmployeeId.value}/matrix`);
  selectedNodeIds.value = new Set(data);
  await nextTick();
  scheduleConnectorRedraw();
}

function getDescendants(nodeId) {
  const ids = [];
  const children = matrixChildrenMap.value[nodeId] || [];
  for (const child of children) {
    if (child.section_code === 'LABEL') {
      ids.push(...getDescendants(child.id));
    } else {
      ids.push(child.id);
      ids.push(...getDescendants(child.id));
    }
  }
  return ids;
}

function toggleNode(nodeId) {
  const node = matrixNodes.value.find(n => n.id === nodeId);
  if (node && node.section_code === 'LABEL') return;
  const next = new Set(selectedNodeIds.value);
  if (next.has(nodeId)) {
    next.delete(nodeId);
    for (const descId of getDescendants(nodeId)) {
      next.delete(descId);
    }
  } else {
    next.add(nodeId);
  }
  selectedNodeIds.value = next;
}

function getSelectableIds(ids) {
  return ids.filter(id => {
    const node = matrixNodes.value.find(n => n.id === id);
    return node && node.section_code !== 'LABEL';
  });
}

async function saveSelections() {
  if (!selectedEmployeeId.value) return;
  await api.put(`/employees/${selectedEmployeeId.value}/matrix`, {
    matrix_node_ids: getSelectableIds(Array.from(selectedNodeIds.value)),
  });
  alert('Selections saved.');
}

// Drag-to-scroll
let isDragging = false;
let dragStartX = 0;
let dragStartY = 0;
let scrollStartX = 0;
let scrollStartY = 0;

function onDragStart(e) {
  if (e.target.closest('.checkbox-label') || e.target.closest('button') || e.target.closest('select')) return;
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

// SVG connectors
function drawAllConnectors() {
  document.querySelectorAll('.select-output-tree .dt-root-wrap').forEach((wrap) => {
    const svg = wrap.querySelector('.dt-svg');
    if (!svg) return;
    const wrapRect = wrap.getBoundingClientRect();
    const container = treeContainer.value;
    const containerRect = container ? container.getBoundingClientRect() : { left: 0, top: 0 };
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

function scheduleConnectorRedraw() {
  requestAnimationFrame(() => {
    requestAnimationFrame(() => drawAllConnectors());
  });
}

onMounted(async () => {
  await loadWorkers();
  await loadMatrixNodes();
  scheduleConnectorRedraw();
});

window.addEventListener('resize', scheduleConnectorRedraw);
</script>

<style scoped>
.select-output-section {
  border: 1px solid #e3e5e8;
  border-radius: 8px;
  padding: 16px;
}

.select-output-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
}

.select-output-header h3 {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
}

.select-output-controls {
  display: flex;
  align-items: center;
  gap: 10px;
}

.select-output-controls .field-label {
  margin: 0;
  font-weight: 500;
  color: #374151;
}

/* Custom styled dropdown */
.custom-select {
  position: relative;
  display: inline-flex;
  align-items: center;
}

.custom-select select {
  appearance: none;
  -webkit-appearance: none;
  background: #fff;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  padding: 8px 36px 8px 14px;
  font-size: 14px;
  color: #1f2937;
  min-width: 220px;
  cursor: pointer;
  transition: border-color 0.15s, box-shadow 0.15s;
  outline: none;
}

.custom-select select:hover {
  border-color: #9ca3af;
}

.custom-select select:focus {
  border-color: #6366f1;
  box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
}

.select-arrow {
  position: absolute;
  right: 12px;
  pointer-events: none;
  color: #6b7280;
  display: flex;
  align-items: center;
}

/* Tree container */
.select-output-tree {
  border: 1px solid #e3e5e8;
  border-radius: 8px;
  padding: 16px;
  max-height: 420px;
  overflow-y: auto;
  cursor: grab;
  user-select: none;
  position: relative;
}

.select-output-tree :deep(.dt-child) {
  margin: 14px 0;
}

.select-output-tree :deep(.dt-children) {
  margin-left: 40px;
  gap: 4px;
}

.select-output-tree :deep(.dt-card) {
  padding: 8px 14px;
  gap: 8px;
}

.select-output-tree :deep(.dt-root) {
  margin-bottom: 16px;
}

.select-output-tree:active {
  cursor: grabbing;
}

.select-output-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-top: 16px;
  padding-top: 12px;
  border-top: 1px solid #e3e5e8;
}

.selected-count {
  font-size: 13px;
  color: #6d7076;
}

/* SVG connector layer */
.dt-root-wrap {
  position: relative;
}

.dt-svg {
  position: absolute;
  top: 0;
  left: 0;
  pointer-events: none;
  z-index: 0;
}

.dt-root {
  position: relative;
  z-index: 1;
}
</style>
