<template>
  <div class="guild-rail">
    <div class="guild-icon active">DB<span></span></div>
  </div>

  <div class="sidebar">
    <div class="sidebar-header">
      <span>IPCR GENERATOR</span>
      <span class="env-badge preview">preview</span>
    </div>
    <div class="channel-list">
      <div class="channel-category">IPCR modules</div>
      <router-link to="/employees" class="nav-item" active-class="active">create-employee</router-link>
      <router-link to="/matrix" class="nav-item" active-class="active">create-output</router-link>
      <router-link to="/ipcr-employees" class="nav-item" active-class="active">ipcr-employees</router-link>
      <router-link to="/select-output-employee" class="nav-item" active-class="active">select-output-employee</router-link>
    </div>
    <div class="user-panel">
      <div class="settings-row" @click="settingsOpen = true">
        <span>Settings</span>
        <span class="settings-divider"></span>
        <svg width="22" height="22" viewBox="0 0 24 24" fill="#000000" xmlns="http://www.w3.org/2000/svg">
          <path d="M22.7 19.3 16 12.6c1-2.3.6-5.1-1.3-7-2.3-2.3-5.9-2.5-8.4-.6l4.5 4.5-3.2 3.2-4.5-4.5C1.1 10.6 1.4 14.2 3.7 16.5c1.9 1.9 4.7 2.3 7 1.3l6.7 6.7c.4.4 1 .4 1.4 0l3.9-3.9c.4-.4.4-1.1 0-1.5Z"/>
        </svg>
      </div>
    </div>
  </div>

  <div class="main">
    <div class="content-header">
      <h1>{{ pageTitle }}</h1>
    </div>
    <div class="content">
      <router-view />
    </div>
  </div>

  <div class="modal-overlay" :class="{ active: settingsOpen }">
    <div class="modal-box">
      <div class="modal-header"><p class="modal-title">Settings</p></div>
      <div class="modal-body">Settings panel coming soon — export PDF, export Excel, dark mode.</div>
      <div class="modal-footer">
        <button class="secondary" @click="settingsOpen = false">Close</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useRoute } from 'vue-router';

const settingsOpen = ref(false);
const route = useRoute();
const pageTitle = computed(() => route.meta.title || route.name || '');
</script>