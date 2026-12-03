/* Boundary source: https://github.com/faeldon/philippines-json-maps/tree/2023-4q
   Source file: 2023/geojson/provdists/hires/municities-provdist-601900000.0.1.json
   Extracted Dao feature only; coordinate rounding to 6 decimal places.
   Underlying data: NAMRIA and PSA via OCHA COD-AB (https://data.humdata.org/dataset/cod-ab-phl).
   CC BY-IGO: https://creativecommons.org/licenses/by/3.0/igo/

The MIT License (MIT)
Copyright (c) James Faeldon
Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:
The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.
THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
*/
// Dao municipal reference outline — NAMRIA / PSA via OCHA COD-AB.
// Source: faeldon/philippines-json-maps, 2023-4q, 10% resolution; coordinates rounded to 6 decimals.
// Data: CC BY-IGO; see attribution and accompanying notice. Not a cadastral/legal boundary.
(function (boundaryMap) {
    const paneName = 'tnDaoBoundaryPane';
    if (boundaryMap.getPane(paneName)) return;
    // Dedicated pane above imagery, below normal overlays and markers. No pointer interception.
    try {
        const renderer = L.svg({pane: paneName, padding: 0.5});
        if (!renderer) return; // Optional visual enhancement; the existing map remains usable.
        const pane = boundaryMap.createPane(paneName);
        pane.style.zIndex = '350';
        pane.style.pointerEvents = 'none';
        const geometry = {"type":"Feature","id":601902000,"properties":{"adm3_psgc":"0601902000","name":"Dao","province":"Capiz"},"geometry":{"type":"Polygon","coordinates":[[[122.749779,11.356698],[122.744497,11.359073],[122.743539,11.370148],[122.744007,11.375285],[122.742909,11.384845],[122.743866,11.384586],[122.744527,11.384764],[122.744514,11.385171],[122.744387,11.385489],[122.74482,11.385794],[122.744807,11.386124],[122.744362,11.386289],[122.744004,11.386097],[122.744104,11.386522],[122.744514,11.387052],[122.744845,11.387675],[122.745005,11.388341],[122.744692,11.388921],[122.74468,11.389353],[122.744349,11.389557],[122.744311,11.389849],[122.745112,11.389633],[122.745353,11.389887],[122.74543,11.390103],[122.745824,11.389913],[122.746205,11.390218],[122.746193,11.390536],[122.746498,11.390841],[122.746841,11.39154],[122.746866,11.391883],[122.746599,11.392303],[122.746243,11.392455],[122.746243,11.393358],[122.746663,11.393333],[122.74693,11.393485],[122.747451,11.393472],[122.747578,11.393714],[122.7474,11.394311],[122.746739,11.394706],[122.746777,11.395049],[122.74726,11.395151],[122.747934,11.395583],[122.747947,11.396028],[122.747705,11.396193],[122.747731,11.396435],[122.747464,11.396918],[122.747934,11.397337],[122.747934,11.397668],[122.747235,11.397604],[122.746549,11.397986],[122.746193,11.398469],[122.746536,11.399231],[122.746688,11.399753],[122.746739,11.400261],[122.746879,11.400541],[122.747642,11.401088],[122.747693,11.401583],[122.746815,11.401927],[122.746205,11.402105],[122.745481,11.40213],[122.744794,11.401978],[122.744133,11.40161],[122.741874,11.403787],[122.741548,11.408727],[122.735482,11.419489],[122.734806,11.424048],[122.728394,11.419873],[122.71807,11.416118],[122.698491,11.415123],[122.688836,11.404939],[122.687967,11.404016],[122.687799,11.403767],[122.687718,11.403064],[122.68783,11.40239],[122.687797,11.402021],[122.687479,11.40182],[122.687033,11.401844],[122.685913,11.402099],[122.685317,11.402328],[122.684746,11.402486],[122.684384,11.402476],[122.683805,11.40235],[122.683429,11.402198],[122.682929,11.401889],[122.682558,11.401383],[122.682093,11.401174],[122.681204,11.401689],[122.680969,11.40158],[122.680683,11.400875],[122.680379,11.400579],[122.680091,11.400437],[122.679546,11.400504],[122.679272,11.400739],[122.67933,11.401507],[122.679265,11.401829],[122.678961,11.402032],[122.678381,11.402199],[122.677716,11.401754],[122.677304,11.40182],[122.677044,11.401781],[122.676805,11.401497],[122.676861,11.400594],[122.676728,11.400411],[122.676222,11.400247],[122.674865,11.399969],[122.674014,11.399702],[122.67341,11.400098],[122.669648,11.401017],[122.667085,11.400413],[122.665585,11.400947],[122.66437,11.400565],[122.659884,11.395486],[122.659174,11.390534],[122.654608,11.38335],[122.654019,11.380874],[122.656515,11.377601],[122.654126,11.375155],[122.653858,11.372753],[122.646907,11.366854],[122.649265,11.357901],[122.65601,11.353395],[122.65618,11.353243],[122.660952,11.352903],[122.663422,11.351242],[122.664164,11.350662],[122.664575,11.350612],[122.664789,11.351363],[122.665073,11.351765],[122.665568,11.35177],[122.666317,11.350557],[122.667095,11.350058],[122.668066,11.350224],[122.669522,11.350752],[122.670475,11.35128],[122.672286,11.353785],[122.672739,11.353764],[122.676112,11.351971],[122.676743,11.351585],[122.676831,11.351032],[122.676417,11.350352],[122.675648,11.3493],[122.674762,11.348155],[122.674433,11.346161],[122.675283,11.345491],[122.677783,11.345871],[122.678949,11.34639],[122.680372,11.344295],[122.685802,11.346186],[122.693261,11.347445],[122.700393,11.34595],[122.707977,11.34281],[122.712466,11.340469],[122.726489,11.332946],[122.727519,11.335475],[122.72761,11.335574],[122.742475,11.332621],[122.742979,11.33199],[122.746828,11.331737],[122.751625,11.338178],[122.758559,11.344888],[122.752692,11.344947],[122.753493,11.347515],[122.753376,11.348625],[122.752921,11.349487],[122.753071,11.350306],[122.752828,11.351205],[122.751399,11.352072],[122.75072,11.353134],[122.75058,11.355551],[122.749779,11.356698]]]}};
        const base = {pane: paneName, renderer, interactive: false, bubblingMouseEvents: false,
            fill: false, opacity: 0.95, lineCap: 'round', lineJoin: 'round', smoothFactor: 0.5};
        const outline = L.geoJSON(geometry, {pane: paneName, interactive: false,
            style: {...base, color: '#172033', weight: 5}}).addTo(boundaryMap);
        const accent = L.geoJSON(geometry, {pane: paneName, interactive: false,
            style: {...base, color: 'var(--tn-accent, #2563eb)', weight: 3}}).addTo(boundaryMap);
        // SVG descendants can opt into pointer events by default; explicitly prohibit that here.
        [outline, accent].forEach(group => group.eachLayer(layer => {
            const path = layer.getElement();
            if (path) path.style.pointerEvents = 'none';
        }));
        boundaryMap.attributionControl?.addAttribution('Dao boundary: NAMRIA / PSA via <a href="https://data.humdata.org/dataset/cod-ab-phl" target="_blank" rel="noopener noreferrer">OCHA COD-AB</a> (2023)');
    } catch (error) {
        // The map, markers and existing controls must remain usable if SVG fails.
        console.warn('Dao boundary overlay unavailable.', error);
    }
})({{ $tnBoundaryMap }});
