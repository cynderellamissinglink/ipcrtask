<template>
  <div class="dt-node-row">
    <div
      class="dt-card"
      :class="{ core: depth === 0, 'label-connector': isLabel }"
      :data-key="node.id"
      :data-parent-key="node.parent_id || undefined"
    >
      <template v-if="!isLabel">
        <label class="checkbox-label" :class="{ disabled: !canCheck }" @click.stop>
          <input
            type="checkbox"
            :checked="checked"
            :disabled="!canCheck"
            @change="$emit('toggle', node.id)"
          />
        </label>
      </template>
      <span class="matrix-node-badge" :class="badgeClass">{{ badgeText }}</span>
      <span>{{ node.label }}</span>
    </div>

    <div v-if="children.length" class="dt-children">
      <div v-for="child in children" :key="child.id" class="dt-child">
        <TreeNodeCheckbox
          :node="child"
          :children-map="childrenMap"
          :checked-set="checkedSet"
          :parent-selected="isLabel ? parentSelected : checked"
          :depth="isLabel ? depth : depth + 1"
          @toggle="$emit('toggle', $event)"
        />
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  node: Object,
  childrenMap: Object,
  checkedSet: Object,
  depth: Number,
  parentSelected: { type: Boolean, default: true },
});
defineEmits(['toggle']);

const children = computed(() => props.childrenMap[props.node.id] || []);
const isLabel = computed(() => props.node.section_code === 'LABEL');
const checked = computed(() => props.checkedSet.has(props.node.id));
const canCheck = computed(() => props.depth === 0 || props.parentSelected);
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

<style scoped>
.checkbox-label {
  display: flex;
  align-items: center;
  margin-right: 8px;
  cursor: pointer;
}
.checkbox-label.disabled {
  opacity: 0.35;
  cursor: not-allowed;
}
.checkbox-label input[type="checkbox"] {
  width: 16px;
  height: 16px;
  cursor: pointer;
  accent-color: #4f46e5;
}
.checkbox-label.disabled input[type="checkbox"] {
  cursor: not-allowed;
}
.label-connector {
  opacity: 0.7;
}
</style>
