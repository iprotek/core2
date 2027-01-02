<template>  

    <div style="display:inline-block;">
        <input :id="switchID" ref="checkbox" type="checkbox" @change="nativeChange" :data-off-color="off_color" :data-on-color="on_color"> <span v-html="label"> </span>
    </div>

</template>

<script> 

    import { getCurrentInstance } from 'vue';
    
    const enabled = value => value === true || value === 1 || value === '1' || value === 'true';

    export default {
        props: ['off_color', 'on_color', 'value', 'disabled', 'modelValue', 'label'],
        emits: ['input', 'update:modelValue', 'value_changed'],
        data() {
            return { switchID: 'switch-id-' + getCurrentInstance().uid };
        },
        computed: {
            checked() {
                return enabled(this.modelValue === undefined ? this.value : this.modelValue);
            }
        },
        watch: {
            checked: 'setState',
            disabled() {
                this.setDisabled(enabled(this.disabled));
            }
        },
        methods: {
            nativeChange(event) {
                if (!this.plugin) this.value_changed(event.target.checked);
            },
            value_changed(state) {
                this.$emit('input', state);
                this.$emit('update:modelValue', state);
                this.$emit('value_changed', state);
            },
            setDisabled(disabled) {
                if (this.plugin) this.plugin.bootstrapSwitch('disabled', disabled);
                else this.$refs.checkbox.disabled = disabled;
            },
            setOn(check) {
                this.setState(check);
            },
            setState(check) {
                if (!this.plugin) {
                    this.$refs.checkbox.checked = enabled(check);
                    return;
                }
                // Bootstrap Switch ignores disabled writes. Skip change events on hydration.
                const disabled = this.plugin.bootstrapSwitch('disabled');
                if (disabled) this.setDisabled(false);
                this.plugin.bootstrapSwitch('state', enabled(check), true);
                if (disabled) this.setDisabled(true);
            },
            getState() {
                return this.$refs.checkbox.checked;
            }
        },
        mounted() {
            const input = this.$refs.checkbox;
            input.checked = this.checked;
            if (window.jQuery?.fn.bootstrapSwitch) {
                this.plugin = window.jQuery(input).bootstrapSwitch();
                this.plugin.on('switchChange.bootstrapSwitch.vueSwitch', (_, state) => this.value_changed(state));
            }
            this.setDisabled(enabled(this.disabled));
        },
        beforeUnmount() {
            if (this.plugin) this.plugin.off('.vueSwitch').bootstrapSwitch('destroy');
        }
    }
</script>
