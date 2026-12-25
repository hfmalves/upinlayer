import { heatStops } from '../data/heatmap.mjs';

const colorTable = Array.from({ length:256 }, (_,index) => {
    const weight = index / 255;
    const position = heatStops.findIndex(([end],index) => index > 0 && weight <= end);
    const [left,...from] = heatStops[position - 1];
    const [right,...to] = heatStops[position];
    const ratio = (weight - left) / (right - left);
    return from.map((value,channel) => Math.round(value + ratio * (to[channel] - value)));
});

function makeKernel(radius) {
    const kernel = document.createElement('canvas');
    kernel.width = kernel.height = radius * 2;
    const context = kernel.getContext('2d');
    const gradient = context.createRadialGradient(radius,radius,0,radius,radius,radius);
    gradient.addColorStop(0,'#fff');
    gradient.addColorStop(.34,'#ffffffa0');
    gradient.addColorStop(.66,'#ffffff38');
    gradient.addColorStop(1,'#ffffff00');
    context.fillStyle = gradient;
    context.fillRect(0,0,kernel.width,kernel.height);
    return kernel;
}

export function densityLayer(L) {
    const Density = L.Layer.extend({
        onAdd(map) {
            this.canvas = L.DomUtil.create('canvas','ah-heatmap-density',map.getPane('visitorDensity'));
            this.canvas.setAttribute('aria-hidden','true');
            this.context = this.canvas.getContext('2d',{ willReadFrequently:true });
            map.on('move zoom resize',this.schedule,this);
            this.schedule();
        },
        onRemove(map) {
            map.off('move zoom resize',this.schedule,this);
            cancelAnimationFrame(this.frame);
            this.frame = null;
            this.canvas.remove();
        },
        setData(points,radius,intensity) {
            this.settings = { points,radius,intensity };
            this.schedule();
        },
        schedule() {
            if (!this._map || this.frame != null) return;
            this.frame = requestAnimationFrame(() => { this.frame = null; this.draw(); });
        },
        draw() {
            if (!this.settings || !this.canvas) return;
            const { points,radius,intensity } = this.settings;
            const { x:width,y:height } = this._map.getSize();
            if (width === 0 || height === 0) return;
            const context = this.context;
            this.canvas.width = width;
            this.canvas.height = height;
            L.DomUtil.setPosition(this.canvas,this._map.containerPointToLayerPoint([0,0]));
            if (this.kernel?.width !== radius * 2) this.kernel = makeKernel(radius);
            context.globalCompositeOperation = 'lighter';
            const peak = Math.max(...points.map(point => point.weight),1);
            for (const point of points) {
                const { x,y } = this._map.latLngToContainerPoint(point.coordinates);
                if (x + radius < 0 || y + radius < 0 || x - radius > width || y - radius > height) continue;
                context.globalAlpha = Math.min(1,point.weight / peak * intensity * .62);
                context.drawImage(this.kernel,x - radius,y - radius);
            }
            const image = context.getImageData(0,0,width,height);
            const pixels = image.data;
            for (let index = 0; index < pixels.length; index += 4) {
                const density = pixels[index + 3];
                if (density < 5) { pixels[index + 3] = 0; continue; }
                const [r,g,b] = colorTable[density];
                pixels[index] = r;
                pixels[index + 1] = g;
                pixels[index + 2] = b;
                pixels[index + 3] = Math.min(206,Math.round(density * 1.45));
            }
            context.putImageData(image,0,0);
        }
    });
    return new Density();
}
