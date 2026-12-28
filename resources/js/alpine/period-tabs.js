export default function periodTabs(defaultPeriod = '7d') {
    return {
        period: defaultPeriod,
        setPeriod(nextPeriod) {
            this.period = nextPeriod;
        },
        isPeriod(target) {
            return this.period === target;
        },
    };
}
