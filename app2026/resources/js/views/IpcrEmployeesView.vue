<template>
  <div>
    <div class="list-toolbar">
      <span class="employee-count">{{ employees.length }} employee(s) with IPCR</span>
      <button @click="dialogOpen = true">+ Create Employee-IPCR</button>
    </div>

    <table class="employee-table" v-if="employees.length">
      <thead>
        <tr>
          <th>Employee</th>
          <th>Email</th>
          <th>IPCR coverage</th>
          <th>Created</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="emp in employees" :key="emp.employee_id">
          <td>{{ emp.employee_name }}</td>
          <td class="muted">{{ emp.email || '—' }}</td>
          <td class="muted">
            {{ formatDate(emp.period_start) }} to {{ formatDate(emp.period_end) }}
          </td>
          <td class="muted">{{ formatDate(emp.created_at) }}</td>
          <td>
            <div style="display: flex; gap: 6px;">
              <button class="secondary" style="padding: 8px 12px; font-size: 12px;" @click="viewIpcr(emp)">View IPCR</button>
              <button class="btn-delete" style="padding: 8px 10px; font-size: 12px;" @click="deleteIpcr(emp)">&#128465;</button>
            </div>
          </td>
        </tr>
      </tbody>
    </table>
    <div v-else class="list-empty">No employees have an IPCR yet.</div>

    <div class="modal-overlay" :class="{ active: dialogOpen }">
      <div class="modal-box">
        <div class="modal-header"><p class="modal-title">Create employee IPCR</p></div>
        <div class="modal-body">
          <label class="field-label">Employee</label>
          <select v-model="form.employee_id">
            <option value="">Select employee</option>
            <option v-for="emp in workers" :key="emp.id" :value="emp.id">
              {{ emp.full_name }}
            </option>
          </select>

          <label class="field-label">Period start</label>
          <input v-model="form.period_start" type="date">

          <label class="field-label">Period end</label>
          <input v-model="form.period_end" type="date">
        </div>
        <div class="modal-footer between">
          <button class="secondary" @click="dialogOpen = false">Cancel</button>
          <button @click="submit">Create</button>
        </div>
      </div>
    </div>

    <div class="modal-overlay" :class="{ active: ipcrDialogOpen }">
      <div class="modal-box ipcr-modal-box">
        <div class="modal-header"><p class="modal-title">IPCR Template</p></div>
        <div class="modal-body ipcr-template-body">
          <div v-if="selectedIpcr" class="ipcr-template-header">
            <div><strong>Employee:</strong> {{ selectedIpcr.employee_name }}</div>
            <div><strong>Period:</strong> {{ formatDate(selectedIpcr.period_start) }} - {{ formatDate(selectedIpcr.period_end) }}</div>
          </div>

          <div v-if="workbookLoading" class="list-loading">Loading workbook template...</div>
          <div v-else-if="workbookError" class="list-empty">{{ workbookError }}</div>
          <div v-else class="ipcr-sheet-scroll">
              <table class="workbook-sheet-table">
                <colgroup>
                  <col v-for="(w, ci) in workbookColWidths" :key="`col-${ci}`" :style="{ width: w + 'px', minWidth: w + 'px' }">
                </colgroup>
                <tbody>
                  <tr
                    v-for="(row, rowIndex) in workbookRows"
                    :key="`row-${rowIndex}`"
                    :style="workbookRowHeights[rowIndex] ? { height: workbookRowHeights[rowIndex] + 'px' } : undefined"
                    :class="rowClass(row)"
                  >
                    <template v-for="(cell, colIndex) in row" :key="`cell-${rowIndex}-${colIndex}`">
                      <td
                        v-if="!cell.skipped"
                        :rowspan="cell.rowspan > 1 ? cell.rowspan : undefined"
                        :colspan="cell.colspan > 1 ? cell.colspan : undefined"
                        :class="{ 'ipcr-center': cell.colspan >= 10 }"
                      >
                        <select
                          v-if="cell.widget === 'select'"
                          :value="cell.widgetValue"
                          @change="cell.widgetValue = $event.target.value"
                          class="cell-widget-select"
                        >
                          <option v-for="opt in cell.widgetOptions" :key="opt" :value="opt">{{ opt }}</option>
                        </select>
                        <input
                          v-else-if="cell.widget === 'input'"
                          type="text"
                          :value="cell.widgetValue"
                          @input="cell.widgetValue = $event.target.value"
                          class="cell-widget-input"
                        />
                        <span v-else v-html="replacePlaceholders(cell.html) || replacePlaceholders(cell.display)"></span>
                      </td>
                    </template>
                  </tr>
                </tbody>
              </table>
          </div>
        </div>
        <div class="modal-footer between">
          <button class="secondary" @click="ipcrDialogOpen = false">Close</button>
          <button @click="saveWorkbook" :disabled="workbookLoading">Save</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import api from '../api';

let XLSX = null;

const employees = ref([]);
const workers = ref([]);
const allNodes = ref([]);
const dialogOpen = ref(false);
const ipcrDialogOpen = ref(false);
const selectedIpcr = ref(null);
const form = ref({ employee_id: '', period_start: '', period_end: '' });
const workbookRows = ref([]);
const workbookColWidths = ref([]);
const workbookRowHeights = ref([]);
const workbookLoading = ref(false);
const workbookError = ref('');
const workbookMerges = ref([]);
const workbookPerfRow = ref(-1);
const workbookOrigStartRow = ref(0);
const workbookOrigStartCol = ref(0);
function replacePlaceholders(text) {
  if (!text || !selectedIpcr.value) return text;
  const emp = selectedIpcr.value;
  return text
    .replace(/\[EMPLOYEE_NAME\]/g, emp.employee_name || '')
    .replace(/\[DATE\]/g, emp.period_start ? formatDate(emp.period_start) : '')
    .replace(/\[START DATE\]/g, emp.period_start ? formatDate(emp.period_start) : '')
    .replace(/\[END DATE\]/g, emp.period_end ? formatDate(emp.period_end) : '')
    .replace(/\[POSITION\]/g, emp.position || '')
    .replace(/\[OFFICE\]/g, emp.office || '');
}

function rowClass(row) {
  for (const cell of row) {
    if (cell.skipped) continue;
    const t = (cell.display || '').trim();
    if (t === 'A. PERFORMANCE') return 'xlp-section';
    if (t === 'CORE FUNCTION' || cell.isCoreFn) return 'xlp-core';
    if (cell.isLabel) return 'xlp-label';
    if (t === 'MAIN FUNCTION' || cell.isMainFn) return 'xlp-main';
    if (t === 'SUB FUNCTION') return 'xlp-sub-header';
    if (cell.isLineItem) return 'xlp-line';
  }
  return '';
}

(async () => {
  try {
    XLSX = await import('@e965/xlsx');
  } catch (e) {
    console.warn('XLSX library not installed yet. Install with: npm install @e965/xlsx');
  }
})();

function formatDate(value) {
  if (!value) return '—';
  return new Date(value).toLocaleDateString();
}

function readWorkbookSheet(arrayBuffer) {
  if (!XLSX || !XLSX.read) {
    throw new Error('XLSX library not available.');
  }

  const workbook = XLSX.read(arrayBuffer, {
    type: 'array',
    cellDates: true,
    cellStyles: true,
    cellHTML: true,
    raw: false,
  });
  const firstSheetName = workbook.SheetNames[0];
  const sheet = workbook.Sheets[firstSheetName];

  if (!sheet) {
    throw new Error('Workbook does not contain a visible sheet.');
  }

  const refRange = XLSX.utils.decode_range(sheet['!ref'] || 'A1');
  const merges = sheet['!merges'] || [];
  const colWidths = sheet['!cols'] || [];
  const rowHeights = sheet['!rows'] || [];

  let lastRow = refRange.s.r;
  let lastCol = refRange.s.c;
  for (const key of Object.keys(sheet)) {
    if (key.startsWith('!')) continue;
    const m = key.match(/^([A-Z]+)(\d+)$/);
    if (!m) continue;
    const c = XLSX.utils.decode_col(m[1]);
    const r = parseInt(m[2], 10) - 1;
    if (r > lastRow) lastRow = r;
    if (c > lastCol) lastCol = c;
  }
  for (const mg of merges) {
    if (mg.e.r > lastRow) lastRow = mg.e.r;
    if (mg.e.c > lastCol) lastCol = mg.e.c;
  }

  const startRow = refRange.s.r;
  const startCol = refRange.s.c;
  const totalCols = lastCol - startCol + 1;

  const mergeMap = {};
  for (const m of merges) {
    for (let r = m.s.r; r <= m.e.r; r++) {
      for (let c = m.s.c; c <= m.e.c; c++) {
        mergeMap[r + ',' + c] = {
          isTopLeft: r === m.s.r && c === m.s.c,
          rowspan: m.e.r - m.s.r + 1,
          colspan: m.e.c - m.s.c + 1,
        };
      }
    }
  }

  const widths = [];
  for (let c = 0; c < totalCols; c++) {
    const colDef = colWidths[c];
    if (colDef && colDef.wpx) {
      widths.push(Math.max(colDef.wpx, 30));
    } else if (colDef && colDef.wch) {
      widths.push(Math.max(Math.round(colDef.wch * 8) + 6, 30));
    } else {
      widths.push(80);
    }
  }

  const heights = [];
  for (let r = startRow; r <= lastRow; r++) {
    const rd = rowHeights[r];
    if (rd && rd.hpx) {
      heights.push(Math.max(Math.round(rd.hpx), 15));
    } else {
      heights.push(null);
    }
  }

  const grid = [];
  for (let r = startRow; r <= lastRow; r++) {
    const row = [];
    for (let c = startCol; c <= lastCol; c++) {
      const key = r + ',' + c;
      const mergeInfo = mergeMap[key] || null;

      if (mergeInfo && !mergeInfo.isTopLeft) {
        row.push({ skipped: true });
        continue;
      }

      const addr = XLSX.utils.encode_cell({ r, c });
      const cell = sheet[addr];
      const value = cell ? cell.v : '';
      let display = '';
      if (value === undefined || value === null) {
        display = '';
      } else if (typeof value === 'number' && cell && cell.w) {
        display = cell.w;
      } else if (value instanceof Date) {
        display = cell && cell.w ? cell.w : value.toLocaleDateString();
      } else {
        display = String(value);
      }

      let html = null;
      if (cell && cell.h && cell.h !== display) {
        html = cell.h;
      }

      row.push({
        display,
        html,
        rowspan: mergeInfo ? mergeInfo.rowspan : 1,
        colspan: mergeInfo ? mergeInfo.colspan : 1,
        skipped: false,
      });
    }
    grid.push(row);
  }

  return { grid, widths, heights, merges, startRow, startCol };
}

function makeRow(cells) {
  return cells.map(c => ({
    display: c.display || '',
    html: null,
    rowspan: 1,
    colspan: c.colspan || 1,
    skipped: false,
    widget: c.widget || null,
    widgetValue: c.widgetValue || '',
    widgetOptions: c.widgetOptions || [],
    isCoreFn: c.isCoreFn || false,
    isMainFn: c.isMainFn || false,
    isLineItem: c.isLineItem || false,
    isLabel: c.isLabel || false,
  }));
}

function injectMatrixIntoGrid(grid, tree) {
  let perfRow = -1;
  let nextSectionRow = -1;

  for (let i = 0; i < grid.length; i++) {
    for (const cell of grid[i]) {
      if (cell.skipped) continue;
      const t = (cell.display || '').trim();
      if (t === 'A. PERFORMANCE' && perfRow === -1) {
        perfRow = i;
      } else if (perfRow !== -1 && nextSectionRow === -1 && (t === 'OUTPUTS' || t.includes('Total Core'))) {
        nextSectionRow = i;
        break;
      }
    }
  }

  if (perfRow === -1) return grid;

  if (nextSectionRow === -1) nextSectionRow = perfRow + 20;

  const newRows = [];
  let fnNum = 0;

  function renderSubItems(items, parentNum) {
    items.forEach((item, idx) => {
      const label = `${parentNum}.${String.fromCharCode(97 + idx)}.`;
      newRows.push(makeRow([
        { display: label, colspan: 1, isLineItem: true },
        { display: item.label, colspan: 4 },
        { display: '', colspan: 3 },
        { display: '', colspan: 3 },
        { display: '', colspan: 1, widget: 'input', widgetValue: '' },
        { display: '', colspan: 1, widget: 'input', widgetValue: '' },
        { display: '', colspan: 1, widget: 'input', widgetValue: '' },
        { display: '', colspan: 1, widget: 'input', widgetValue: '' },
        { display: '', colspan: 3 },
      ]));
      if (item.children && item.children.length > 0) {
        renderSubItems(item.children, label);
      }
    });
  }

  let coreNum = 0;

  for (const core of tree) {
    coreNum++;
    newRows.push(makeRow([
      { display: `A.${coreNum}`, colspan: 1, isCoreFn: true },
      { display: core.label, colspan: 4 },
      { display: '', colspan: 3 },
      { display: '', colspan: 3 },
      { display: '', colspan: 4 },
      { display: '', colspan: 3 },
    ]));

    for (const fn of core.functions) {
      if (fn.section_code === 'LABEL') {
        // Label row — bold, no number, spans across
        newRows.push(makeRow([
          { display: '', colspan: 1 },
          { display: fn.label, colspan: 4, isLabel: true },
          { display: '', colspan: 3 },
          { display: '', colspan: 3 },
          { display: '', colspan: 4 },
          { display: '', colspan: 3 },
        ]));
        // Render the functions under this label
        for (const sub of (fn.children || [])) {
          fnNum++;
          newRows.push(makeRow([
            { display: `${fnNum}`, colspan: 1, isMainFn: true },
            { display: sub.label, colspan: 4 },
            { display: '', colspan: 3 },
            { display: '', colspan: 3 },
            { display: '', colspan: 4 },
            { display: '', colspan: 3 },
          ]));
          (sub.children || []).forEach((child, childIdx) => {
            const subNum = `${fnNum}.${childIdx + 1}`;
            newRows.push(makeRow([
              { display: subNum, colspan: 1, isLineItem: true },
              { display: child.label, colspan: 4 },
              { display: '', colspan: 3 },
              { display: '', colspan: 3 },
              { display: '', colspan: 1, widget: 'input', widgetValue: '' },
              { display: '', colspan: 1, widget: 'input', widgetValue: '' },
              { display: '', colspan: 1, widget: 'input', widgetValue: '' },
              { display: '', colspan: 1, widget: 'input', widgetValue: '' },
              { display: '', colspan: 3 },
            ]));
            if (child.children && child.children.length > 0) {
              renderSubItems(child.children, subNum);
            }
          });
        }
        continue;
      }

      fnNum++;
      newRows.push(makeRow([
        { display: `${fnNum}`, colspan: 1, isMainFn: true },
        { display: fn.label, colspan: 4 },
        { display: '', colspan: 3 },
        { display: '', colspan: 3 },
        { display: '', colspan: 4 },
        { display: '', colspan: 3 },
      ]));

      (fn.children || []).forEach((child, childIdx) => {
        const subNum = `${fnNum}.${childIdx + 1}`;
        newRows.push(makeRow([
          { display: subNum, colspan: 1, isLineItem: true },
          { display: child.label, colspan: 4 },
          { display: '', colspan: 3 },
          { display: '', colspan: 3 },
          { display: '', colspan: 1, widget: 'input', widgetValue: '' },
          { display: '', colspan: 1, widget: 'input', widgetValue: '' },
          { display: '', colspan: 1, widget: 'input', widgetValue: '' },
          { display: '', colspan: 1, widget: 'input', widgetValue: '' },
          { display: '', colspan: 3 },
        ]));
        if (child.children && child.children.length > 0) {
          renderSubItems(child.children, subNum);
        }
      });
    }
  }

  grid.splice(perfRow + 1, nextSectionRow - perfRow - 1, ...newRows);

  return grid;
}

async function loadWorkbook(selectedIds) {
  workbookLoading.value = true;
  workbookError.value = '';

  try {
    const { data } = await api.get(`/ipcrs/${selectedIpcr.value.id}/template`, { responseType: 'arraybuffer' });

    let { grid, widths, heights, merges, startRow, startCol } = readWorkbookSheet(data);
    workbookMerges.value = merges;

    // Template has columns A–R (18 cols); trim anything beyond
    while (widths.length > 18) {
      grid = grid.map(row => row.slice(0, -1));
      widths = widths.slice(0, -1);
    }

    let perfRow = -1;
    let nextSectionRow = -1;
    for (let i = 0; i < grid.length; i++) {
      for (const cell of grid[i]) {
        if (cell.skipped) continue;
        const t = (cell.display || '').trim();
        if (t === 'A. PERFORMANCE' && perfRow === -1) perfRow = i;
        else if (perfRow !== -1 && nextSectionRow === -1 && (t === 'OUTPUTS' || t.includes('Total Core'))) {
          nextSectionRow = i;
          break;
        }
      }
    }
    workbookPerfRow.value = perfRow;
    workbookOrigStartRow.value = startRow;
    workbookOrigStartCol.value = startCol;

    if (selectedIds && selectedIds.length > 0) {
      const tree = buildMatrixTree(selectedIds);
      if (tree.length > 0) {
        grid = injectMatrixIntoGrid(grid, tree);
      }
    }

    workbookRows.value = grid;
    workbookColWidths.value = widths;
    workbookRowHeights.value = heights;
  } catch (error) {
    workbookRows.value = [];
    workbookError.value = 'Unable to load the Excel template.';
    console.error('IPCR workbook load failed:', error);
  } finally {
    workbookLoading.value = false;
  }
}

async function loadEmployees() {
  const { data } = await api.get('/ipcrs');
  employees.value = data;
}

async function loadWorkers() {
  const { data } = await api.get('/employees');
  workers.value = data;
}

async function loadAllNodes() {
  const { data } = await api.get('/matrix-nodes');
  allNodes.value = data;
}

function buildMatrixTree(selectedIds) {
  const idSet = new Set(selectedIds.map(Number));

  // Also include LABEL ancestors of selected nodes
  const allNodesById = {};
  allNodes.value.forEach(n => { allNodesById[Number(n.id)] = n; });

  const includeIds = new Set(idSet);
  for (const id of idSet) {
    let node = allNodesById[id];
    while (node && node.parent_id) {
      const parent = allNodesById[Number(node.parent_id)];
      if (parent && parent.section_code === 'LABEL') {
        includeIds.add(Number(parent.id));
        node = parent;
      } else {
        break;
      }
    }
  }

  const nodes = allNodes.value.filter(n => includeIds.has(Number(n.id)));
  const childMap = {};
  nodes.forEach(n => {
    if (n.parent_id) (childMap[Number(n.parent_id)] ||= []).push(n);
  });
  function buildChildren(parentId) {
    return (childMap[parentId] || []).map(child => ({
      ...child,
      children: buildChildren(Number(child.id)),
    }));
  }
  const cores = nodes.filter(n => n.depth === 0);
  return cores.map(core => ({
    ...core,
    functions: buildChildren(Number(core.id)),
  }));
}

async function saveWorkbook() {
  if (!selectedIpcr.value || !XLSX) return;
  workbookLoading.value = true;
  try {
    const cells = [];
    const perfRow = workbookPerfRow.value;
    for (let gi = perfRow + 1; gi < workbookRows.value.length; gi++) {
      let visCol = 0;
      for (const cell of workbookRows.value[gi]) {
        if (cell.skipped) { visCol++; continue; }
        if (cell.widget && cell.widgetValue) {
          cells.push({
            row: workbookOrigStartRow.value + gi,
            col: workbookOrigStartCol.value + visCol,
            value: cell.widgetValue,
          });
        }
        visCol += (cell.colspan || 1);
      }
    }
    await api.post(`/ipcrs/${selectedIpcr.value.id}/template`, { cells });
    alert('Template saved.');
  } catch (e) {
    console.error('Save failed:', e);
    alert('Failed to save template.');
  } finally {
    workbookLoading.value = false;
  }
}

async function submit() {
  if (!form.value.employee_id || !form.value.period_start || !form.value.period_end) return;

  await api.post(`/employees/${form.value.employee_id}/ipcrs`, {
    period_start: form.value.period_start,
    period_end: form.value.period_end,
    generated_by: 'system',
  });

  form.value = { employee_id: '', period_start: '', period_end: '' };
  dialogOpen.value = false;
  await loadEmployees();
}

async function viewIpcr(emp) {
  selectedIpcr.value = emp;
  ipcrDialogOpen.value = true;

  try {
    const { data: selectedIds } = await api.get(`/employees/${emp.employee_id}/matrix`);
    await loadWorkbook(selectedIds);
  } catch (e) {
    console.error('Failed to load matrix:', e);
    await loadWorkbook();
  }
}

async function deleteIpcr(emp) {
  if (!confirm(`Delete IPCR for ${emp.employee_name}?`)) return;
  await api.delete(`/employees/${emp.employee_id}/ipcrs/${emp.id}`);
  await loadEmployees();
}

onMounted(async () => {
  await loadWorkers();
  await loadEmployees();
  await loadAllNodes();
});
</script>

<style scoped>
.cell-widget-select {
  width: 100%;
  box-sizing: border-box;
  border: 1px solid #d1d5db;
  border-radius: 3px;
  padding: 3px 4px;
  font-size: 11px;
  background: #fff;
}
.cell-widget-select:focus {
  outline: none;
  border-color: #5865f2;
}
.cell-widget-input {
  width: 100%;
  box-sizing: border-box;
  border: 1px solid #d1d5db;
  border-radius: 3px;
  padding: 3px 4px;
  font-size: 11px;
  text-align: center;
}
.cell-widget-input:focus {
  outline: none;
  border-color: #5865f2;
}
:deep(.xlp-section td) {
  background: #eef0fd;
  font-weight: 700;
  color: #1e1b4b;
  font-size: 13px;
}
:deep(.xlp-core td) {
  background: #eef0fd;
  font-weight: 700;
  color: #1e1b4b;
  border-left: 3px solid #5865f2;
}
:deep(.xlp-main td) {
  background: #f0f4ff;
  font-weight: 600;
  color: #334155;
}
:deep(.xlp-label td) {
  background: #f5f5f5;
  font-weight: 700;
  font-style: italic;
  color: #475569;
  font-size: 12px;
}
:deep(.xlp-sub-header td) {
  background: #f8fafc;
  font-weight: 600;
  color: #64748b;
  font-size: 11px;
  text-transform: uppercase;
  text-align: center;
}
:deep(.xlp-line td) {
  background: #fff;
}
</style>
