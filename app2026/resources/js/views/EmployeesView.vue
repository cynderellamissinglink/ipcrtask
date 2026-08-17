<template>
  <div>
    <div class="list-toolbar">
      <span class="employee-count">{{ employees.length }} employee(s)</span>
      <button @click="dialogOpen = true">+ Register Employee</button>
    </div>

    <table class="employee-table" v-if="employees.length">
      <thead>
        <tr><th>Full name</th><th>Email</th><th>Date added</th></tr>
      </thead>
      <tbody>
        <tr v-for="emp in employees" :key="emp.id">
          <td>{{ emp.full_name }}</td>
          <td class="muted">{{ emp.email || '—' }}</td>
          <td class="muted">{{ formatDate(emp.created_at) }}</td>
        </tr>
      </tbody>
    </table>
    <div v-else class="list-empty">No employees registered yet.</div>

    <div class="modal-overlay" :class="{ active: dialogOpen }">
      <div class="modal-box">
        <div class="modal-header"><p class="modal-title">Register employee</p></div>
        <div class="modal-body">
          <label class="field-label">Full name</label>
          <input v-model="form.full_name" placeholder="Enter full name">
          <label class="field-label">Email address (optional)</label>
          <input v-model="form.email" placeholder="name@lgu.gov.ph">
        </div>
        <div class="modal-footer between">
          <button class="secondary" @click="dialogOpen = false">Cancel</button>
          <button @click="submit">Register</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import api from '../api';

const employees = ref([]);
const dialogOpen = ref(false);
const form = ref({ full_name: '', email: '' });

function formatDate(value) {
  if (!value) return '';
  return new Date(value).toLocaleDateString();
}

async function loadEmployees() {
  const { data } = await api.get('/employees');
  employees.value = data;
}

async function submit() {
  if (!form.value.full_name.trim()) return;
  await api.post('/employees', form.value);
  form.value = { full_name: '', email: '' };
  dialogOpen.value = false;
  await loadEmployees();
}

onMounted(loadEmployees);
</script>