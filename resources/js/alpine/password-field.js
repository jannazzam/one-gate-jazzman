export default function passwordField() {
    return {
        visible: false,
        toggle() {
            this.visible = !this.visible;
        },
    };
}
