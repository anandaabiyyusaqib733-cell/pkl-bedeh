export function navShell() {
    return {
        open: false,
        show() {
            this.open = true;
            this.$nextTick(() => {
                this.$refs.sidebar.querySelector('a[href]')?.focus();
            });
        },
        close() {
            if (!this.open) return;
            this.open = false;
            this.$refs.toggle?.focus();
        },
    };
}