<template>
  <div class="dt-node-row">
    <div
      class="dt-card"
      :class="{ core: depth === 0, clickable: hasMatrix }"
      :data-key="node.id"
      :data-parent-key="node.parent_id || undefined"
      @click="hasMatrix && $emit('open-matrix', node)"
    >
      <span class="matrix-node-badge" :class="badgeClass">{{ badgeText }}</span>
      <span>{{ node.label }}</span>
      <div class="matrix-node-actions">
        <a v-if="depth === 1 && node.section_code !== 'LABEL' && !parentIsLabel" @click.stop="$emit('add-label', node)">+ Label</a>
        <template v-if="node.section_code !== 'LABEL'">
          <a @click.stop="$emit('rename', node)">Rename</a>
          <a @click.stop="$emit('add-child', node.id)">{{ depth === 0 ? '+ Function' : '+ Sub' }}</a>
          <a @click.stop="$emit('delete', node)">Delete</a>
        </template>
        <template v-else>
          <a @click.stop="$emit('rename', node)">Rename</a>
          <a @click.stop="$emit('delete', node)">Delete</a>
        </template>
      </div>
    </div>

    <div v-if="children.length" class="dt-children">
      <div v-for="child in children" :key="child.id" class="dt-child">
        <TreeNode :node="child" :children-map="childrenMap" :depth="node.section_code === 'LABEL' ? depth : depth + 1" :parent-is-label="node.section_code === 'LABEL'"
          @open-matrix="$emit('open-matrix', $event)"
          @add-child="$emit('add-child', $event)"
          @add-label="$emit('add-label', $event)"
          @rename="$emit('rename', $event)"
          @delete="$emit('delete', $event)" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({ node: Object, childrenMap: Object, depth: Number, parentIsLabel: { type: Boolean, default: false } });
defineEmits(['open-matrix', 'add-child', 'add-label', 'rename', 'delete']);

const children = computed(() => props.childrenMap[props.node.id] || []);
const hasMatrix = computed(() => props.depth > 0 && props.node.section_code !== 'LABEL');
const badgeText = computed(() => {
  if (props.node.section_code === 'LABEL') return 'Function Label';
  if (props.depth === 0) return 'Core Function';
  if (props.depth === 1) return 'Function';
  return 'Sub-function';
});
const badgeClass = computed(() => {
  if (props.node.section_code === 'LABEL') return 'label';
  if (props.depth === 0) return 'core';
  if (props.depth === 1) return 'fn';
  return 'sub';
});
</script>