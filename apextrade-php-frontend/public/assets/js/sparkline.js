/**
 * Sparkline Chart Generator
 * 
 * Creates lightweight SVG sparkline charts for historical performance data.
 * Features:
 * - Pure vanilla JavaScript (no dependencies)
 * - Color coding (green for positive, red for negative)
 * - Hover tooltips with specific values
 * - Smooth animations
 * - GPU-accelerated rendering
 */

class Sparkline {
    /**
     * Create a sparkline chart
     * 
     * @param {HTMLElement} container Container element for the sparkline
     * @param {number[]} data Array of data points
     * @param {Object} options Configuration options
     */
    constructor(container, data, options = {}) {
        this.container = container;
        this.data = data || [];
        this.options = {
            width: options.width || container.clientWidth || 120,
            height: options.height || 40,
            lineWidth: options.lineWidth || 2,
            circleRadius: options.circleRadius || 3,
            positiveColor: options.positiveColor || '#10b981', // green
            negativeColor: options.negativeColor || '#ef4444', // red
            neutralColor: options.neutralColor || '#6b7280', // gray
            showTooltip: options.showTooltip !== false,
            animate: options.animate !== false,
            months: options.months || ['6mo', '5mo', '4mo', '3mo', '2mo', '1mo'],
        };

        if (this.data.length > 0) {
            this.render();
        }
    }

    /**
     * Render the sparkline SVG
     */
    render() {
        // Calculate if overall trend is positive or negative
        const firstValue = this.data[0];
        const lastValue = this.data[this.data.length - 1];
        const isPositive = lastValue >= firstValue;
        const color = isPositive ? this.options.positiveColor : this.options.negativeColor;

        // Create SVG element
        const svg = this.createSVG(this.options.width, this.options.height);
        
        // Calculate scales
        const { xScale, yScale, min, max } = this.calculateScales();

        // Create points for the polyline
        const points = this.data.map((value, index) => {
            const x = xScale(index);
            const y = yScale(value);
            return `${x},${y}`;
        }).join(' ');

        // Create gradient for fill
        const gradientId = 'sparkline-gradient-' + Math.random().toString(36).substr(2, 9);
        const gradient = this.createGradient(gradientId, color, isPositive);
        svg.appendChild(gradient);

        // Create area path (filled)
        const areaPoints = points + ` ${this.options.width},${this.options.height} 0,${this.options.height}`;
        const area = this.createPath(areaPoints, `url(#${gradientId})`);
        svg.appendChild(area);

        // Create line path (stroke)
        const line = this.createLine(points, color);
        svg.appendChild(line);

        // Create data points (circles) and tooltip triggers
        if (this.options.showTooltip) {
            this.data.forEach((value, index) => {
                const x = xScale(index);
                const y = yScale(value);
                const month = this.options.months[index] || `M${index + 1}`;
                
                const circle = this.createCircle(x, y, color);
                const tooltip = this.createTooltip(value, month);
                
                // Tooltip interactions
                circle.addEventListener('mouseenter', () => {
                    circle.setAttribute('r', this.options.circleRadius * 1.5);
                    tooltip.classList.add('active');
                    this.positionTooltip(tooltip, x, y);
                });
                
                circle.addEventListener('mouseleave', () => {
                    circle.setAttribute('r', this.options.circleRadius);
                    tooltip.classList.remove('active');
                });

                svg.appendChild(circle);
                this.container.appendChild(tooltip);
            });
        }

        // Clear container and append SVG
        this.container.innerHTML = '';
        this.container.appendChild(svg);

        // Animate if enabled
        if (this.options.animate) {
            this.animateIn(line);
        }
    }

    /**
     * Calculate scales for x and y axes
     */
    calculateScales() {
        const min = Math.min(...this.data);
        const max = Math.max(...this.data);
        const range = max - min || 1; // Prevent division by zero

        const padding = range * 0.1; // 10% padding

        const xScale = (index) => {
            return (index / (this.data.length - 1)) * this.options.width;
        };

        const yScale = (value) => {
            return this.options.height - ((value - (min - padding)) / (range + padding * 2)) * this.options.height;
        };

        return { xScale, yScale, min, max };
    }

    /**
     * Create SVG element
     */
    createSVG(width, height) {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('width', width);
        svg.setAttribute('height', height);
        svg.setAttribute('viewBox', `0 0 ${width} ${height}`);
        svg.classList.add('sparkline-svg');
        return svg;
    }

    /**
     * Create gradient definition
     */
    createGradient(id, color, isPositive) {
        const defs = document.createElementNS('http://www.w3.org/2000/svg', 'defs');
        const gradient = document.createElementNS('http://www.w3.org/2000/svg', 'linearGradient');
        gradient.setAttribute('id', id);
        gradient.setAttribute('x1', '0%');
        gradient.setAttribute('y1', '0%');
        gradient.setAttribute('x2', '0%');
        gradient.setAttribute('y2', '100%');

        const stop1 = document.createElementNS('http://www.w3.org/2000/svg', 'stop');
        stop1.setAttribute('offset', '0%');
        stop1.setAttribute('style', `stop-color:${color};stop-opacity:0.3`);

        const stop2 = document.createElementNS('http://www.w3.org/2000/svg', 'stop');
        stop2.setAttribute('offset', '100%');
        stop2.setAttribute('style', `stop-color:${color};stop-opacity:0`);

        gradient.appendChild(stop1);
        gradient.appendChild(stop2);
        defs.appendChild(gradient);

        return defs;
    }

    /**
     * Create filled area path
     */
    createPath(points, fill) {
        const path = document.createElementNS('http://www.w3.org/2000/svg', 'polygon');
        path.setAttribute('points', points);
        path.setAttribute('fill', fill);
        path.classList.add('sparkline-area');
        return path;
    }

    /**
     * Create stroke line
     */
    createLine(points, color) {
        const line = document.createElementNS('http://www.w3.org/2000/svg', 'polyline');
        line.setAttribute('points', points);
        line.setAttribute('fill', 'none');
        line.setAttribute('stroke', color);
        line.setAttribute('stroke-width', this.options.lineWidth);
        line.setAttribute('stroke-linecap', 'round');
        line.setAttribute('stroke-linejoin', 'round');
        line.classList.add('sparkline-line');
        return line;
    }

    /**
     * Create data point circle
     */
    createCircle(x, y, color) {
        const circle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
        circle.setAttribute('cx', x);
        circle.setAttribute('cy', y);
        circle.setAttribute('r', this.options.circleRadius);
        circle.setAttribute('fill', color);
        circle.classList.add('sparkline-circle');
        circle.style.cursor = 'pointer';
        circle.style.transition = 'r 0.2s ease-in-out';
        return circle;
    }

    /**
     * Create tooltip element
     */
    createTooltip(value, label) {
        const tooltip = document.createElement('div');
        tooltip.classList.add('sparkline-tooltip');
        tooltip.innerHTML = `
            <div class="sparkline-tooltip-label">${label}</div>
            <div class="sparkline-tooltip-value">${value >= 0 ? '+' : ''}${value.toFixed(1)}%</div>
        `;
        return tooltip;
    }

    /**
     * Position tooltip near a data point
     */
    positionTooltip(tooltip, x, y) {
        const containerRect = this.container.getBoundingClientRect();
        
        // Position above the point
        tooltip.style.left = x + 'px';
        tooltip.style.top = (y - 40) + 'px';
        
        // Adjust if tooltip goes outside container
        requestAnimationFrame(() => {
            const tooltipRect = tooltip.getBoundingClientRect();
            if (tooltipRect.left < containerRect.left) {
                tooltip.style.left = '0px';
            }
            if (tooltipRect.right > containerRect.right) {
                tooltip.style.left = (this.options.width - tooltipRect.width) + 'px';
            }
        });
    }

    /**
     * Animate line drawing
     */
    animateIn(line) {
        const length = line.getTotalLength();
        line.style.strokeDasharray = length;
        line.style.strokeDashoffset = length;
        line.style.transition = 'stroke-dashoffset 0.8s ease-in-out';
        
        requestAnimationFrame(() => {
            line.style.strokeDashoffset = '0';
        });
    }

    /**
     * Update sparkline data
     * 
     * @param {number[]} newData New data points
     */
    update(newData) {
        this.data = newData;
        this.render();
    }
}

/**
 * Initialize all sparklines on the page
 */
function initSparklines() {
    document.querySelectorAll('[data-sparkline]').forEach(element => {
        const data = JSON.parse(element.getAttribute('data-sparkline'));
        const months = element.getAttribute('data-sparkline-months');
        
        const options = {
            width: element.clientWidth || 120,
            height: 40,
        };
        
        if (months) {
            options.months = JSON.parse(months);
        }
        
        new Sparkline(element, data, options);
    });
}

// Auto-initialize on DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSparklines);
} else {
    initSparklines();
}

// Export for use in modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = Sparkline;
}
