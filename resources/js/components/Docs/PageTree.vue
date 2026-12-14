<template>
  <ul class="page-tree">
    <li v-for="node in nodes" :key="node.id">
      <div class="page-tree-row" :class="{ active: node.id === activeId }" :style="{ paddingLeft: `${4 + depth * 16}px` }">
        <button
          v-if="node.children.length"
          type="button"
          class="page-tree-toggle"
          :aria-expanded="String(isOpen(node))"
          :aria-label="`${isOpen(node) ? 'Collapse' : 'Expand'} ${node.title}`"
          @click="$emit('toggle', node.id)"
        >
          <va-icon :type="isOpen(node) ? 'angle-down' : 'angle-right'" size="12px"/>
        </button>
        <span v-else class="page-tree-bullet" aria-hidden="true"/>
        <a :href="node.url" class="page-tree-link" :aria-current="node.id === activeId ? 'page' : null">{{ node.title }}</a>
      </div>
      <PageTree
        v-if="node.children.length && isOpen(node)"
        :nodes="node.children"
        :active-id="activeId"
        :open-ids="openIds"
        :depth="depth + 1"
        @toggle="$emit('toggle', $event)"
      />
    </li>
  </ul>
</template>

<script>
/** Recursive page tree (Space::tree()). Expansion state lives in the parent (`openIds`, "toggle" event). */
export default {
    name: 'PageTree',
    props: {
        nodes: { type: Array, required: true },
        activeId: { type: Number, default: null },
        openIds: { type: Array, default: () => [] },
        depth: { type: Number, default: 0 },
    },
    methods: {
        isOpen(node) {
            return this.openIds.includes(node.id);
        },
    },
};

/**
 * Ids of the nodes on the path to `id` (inclusive), so the tree opens on the current page.
 * @param {{ id: number, children: any[] }[]} nodes
 * @param {number|null} id
 * @returns {number[]}
 */
export function pathTo(nodes, id) {
    for (const node of nodes) {
        if (node.id === id) return [node.id];
        const below = pathTo(node.children, id);
        if (below.length) return [node.id, ...below];
    }
    return [];
}

/**
 * Flattened tree as select options with indentation ("— Child"), optionally without a subtree.
 * @param {{ id: number, title: string, children: any[] }[]} nodes
 * @param {number|null} [exclude]  id whose subtree is left out (a page cannot move under itself)
 * @param {number} [depth]
 * @returns {{ value: number, label: string }[]}
 */
export function treeOptions(nodes, exclude = null, depth = 0) {
    return nodes.flatMap(node => (node.id === exclude ? [] : [
        { value: node.id, label: `${'— '.repeat(depth)}${node.title}` },
        ...treeOptions(node.children, exclude, depth + 1),
    ]));
}
</script>

<style scoped>
.page-tree {
    list-style: none;
    margin: 0;
    padding: 0;
}

.page-tree-row {
    display: flex;
    align-items: center;
    gap: 4px;
    min-height: 30px;
    border-radius: 3px;
    padding-right: 8px;
}

.page-tree-row:hover {
    background: #ebecf0;
}

.page-tree-row.active {
    background: #e9f2ff;
}

.page-tree-row.active a.page-tree-link:not(.va-btn) {
    color: #0c66e4;
    font-weight: 500;
}

.page-tree-toggle {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 20px;
    height: 20px;
    padding: 0;
    border: 0;
    border-radius: 3px;
    background: none;
    color: #42526e;
    cursor: pointer;
}

.page-tree-toggle:hover {
    background: #dfe1e6;
}

.page-tree-bullet {
    width: 20px;
    height: 20px;
    position: relative;
    flex-shrink: 0;
}

.page-tree-bullet::after {
    content: "";
    position: absolute;
    top: 8px;
    left: 8px;
    width: 4px;
    height: 4px;
    border-radius: 50%;
    background: #6b778c;
}

.page-tree a.page-tree-link:not(.va-btn) {
    flex: 1;
    min-width: 0;
    padding: 4px 0;
    color: #42526e;
    font-size: 14px;
    text-decoration: none;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.page-tree a.page-tree-link:not(.va-btn):hover {
    color: #172b4d;
    text-decoration: none;
}
</style>
