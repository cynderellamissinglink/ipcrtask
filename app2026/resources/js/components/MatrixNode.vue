<template>
  <div class="d-flex align-start">
    <v-chip
      :color="badgeColor"
      :variant="depth === 0 ? 'tonal' : 'flat'"
      class="node-card"
      :class="{ clickable: hasMatrix }"
      @click="hasMatrix && $emit('open-matrix', node.label)"
    >
      <span class="text-caption font-weight-bold mr-2 text-uppercase">{{ badgeText }}</span>
      {{ node.label }}
      <v-btn v-if="depth < 2 || true" icon="mdi-plus" size="x-small" variant="text" class="ml-2" @click.stop="$emit('add-child', node.id)" />
    </v-chip>

    <div v-if="children.length" class="ml-8 d-flex flex-column">
      <div v-for="child in children" :key="child.id" class="my-2">
        <MatrixNode :node="child" :children-map="childrenMap" :depth="depth + 1" @open-matrix="$emit('open-matrix', $event)" @add-child="$emit('add-child', $event)" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  node: Object,
  childrenMap: Object,
  depth: Number,
});
defineEmits(['open-matrix', 'add-child']);

const children = computed(() => props.childrenMap[props.node.id] || []);
const hasMatrix = computed(() => props.depth > 0);
const badgeText = computed(() => {
  if (props.depth === 0) return 'Core Function';
  if (props.depth === 1) return 'Function';
  return 'Sub-function';
});
const badgeColor = computed(() => {
  if (props.depth === 0) return 'primary';
  if (props.depth === 1) return 'success';
  return 'grey-lighten-2';
});
</script>

<style scoped>
.node-card { cursor: default; }
.node-card.clickable { cursor: pointer; }
</style>