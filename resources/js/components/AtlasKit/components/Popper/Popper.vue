<script>
    import Popper from 'popper.js';

    export default {
        name: 'Popper',
        props: {
            // Callers pass $refs.x, which is undefined during their first render: tolerated, see initPopper().
            targetElement: {
                type: HTMLElement,
                default: undefined
            },
            placement: {
                type: String,
                default: 'bottom-end'
            },
            flipBehavior: {
                type: [String, Array],
                default: 'flip'
            },
            offset: {
                type: String,
                default: '0,5'
            },
            transitionDelay: {
                type: Number,
                default: 0
            },
            boundariesElement: {
                type: [String, HTMLElement, Function],
                default: 'viewport'
            },
            positionFixed: {
                type: Boolean,
                default: false
            }
        },
        mounted() {
            this.$nextTick(() => {
                this.initPopper();
            });
        },
        beforeDestroy() {
            const { popper } = this;
            if (popper) setTimeout(() => popper.destroy(), this.transitionDelay);
        },
        methods: {
            initPopper(retried = false) {
                if (!this.targetElement) {
                    // The parent's $refs are filled after its render; give it one more tick.
                    if (!retried) {
                        // Re-render the parent so its :target-element="$refs.x" binding is evaluated again.
                        if (this.$parent) this.$parent.$forceUpdate();
                        this.$nextTick(() => this.initPopper(true));
                    } else {
                        console.warn(`[Popper] no target element (parent: ${this.$parent && this.$parent.$options.name})`);
                    }
                    return;
                }
                const [defaultSlot] = this.$slots.default;
                const boundariesElement = typeof this.boundariesElement === 'function' ? this.boundariesElement() : this.boundariesElement;
                this.popper = new Popper(this.targetElement, defaultSlot.elm, {
                    placement: this.placement,
                    positionFixed: this.positionFixed,
                    modifiers: {
                        offset: { offset: this.offset },
                        preventOverflow: {
                            boundariesElement
                        },
                        flip: {
                            behavior: this.flipBehavior
                        }
                    }
                });
            },
            update() {
                if (this.popper) {
                    this.popper.update();
                }
            }
        },
        render() {
            const [defaultSlot] = this.$slots.default;
            return defaultSlot;
        }
    };
</script>
