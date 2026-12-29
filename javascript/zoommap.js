// Zoom Map marker lines: x,y|label|color. Color is optional.
function zoomMapMarkerIcon(value) {
    var colors = {
        red: '#ef4444',
        green: '#22b65e',
        blue: '#3688ff',
        yellow: '#ffda26',
        white: '#ffffff',
        purple: '#ad65ff',
        amber: '#f59e0b'
    };
    var key = (value || '').trim().toLowerCase();
    var color = Object.prototype.hasOwnProperty.call(colors, key) ? colors[key] : key;
    if (!/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/.test(color)) {
        return null;
    }

    // Match Leaflet's default tip and popup anchors. A two-tone outline
    // keeps light and dark pins visible against either kind of map.
    var path = 'M12 39C9 32 1.5 22 1.5 12a10.5 10.5 0 1 1 21 0C22.5 22 15 32 12 39Z';
    return L.divIcon({
        className: 'zoommap-pin',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
        html: '<svg width="25" height="41" viewBox="0 0 25 41" aria-hidden="true" stroke-linejoin="round">' +
            '<path d="' + path + '" stroke="white" stroke-width="3"/>' +
            '<path d="' + path + '" stroke="#18212d" stroke-width="1.5" fill="' + color + '"/>' +
            '<circle cx="12" cy="12" r="4" fill="white" stroke="#18212d"/></svg>'
    });
}

jQuery.fn.zoommap = function (){
    $('.zoommap',this).each(function(){
        var pThis=$(this);
        var imgUrl=pThis.data('mapimage')
        var zoomAttribute = pThis.attr('data-initial-zoom');
        var requestedZoom = zoomAttribute ? Number(zoomAttribute) : NaN;
        var initialZoom = Number.isInteger(requestedZoom) && requestedZoom >= -5 && requestedZoom <= 5
            ? requestedZoom
            : null;
        var userMapImg = new Image();

        userMapImg.onload = function(){
          var height = userMapImg.height;
          var width = userMapImg.width;

          // use the dimensions of the loaded image
          var text=pThis.html();
          pThis.text('').show();
          var map = L.map(pThis[0], {crs: L.CRS.Simple,minZoom: -5});
          var bounds = [[0,0], [height,width]];
          var image = L.imageOverlay(imgUrl, bounds).addTo(map);
          map.fitBounds(bounds);

          var lines = text.split("<br>");
          var setInitialZoom=false;
          for(var i=0;i<lines.length;i++){
              var line=$.trim((lines[i]));
              if(line){
                  var bits=line.split('|');
                  var xy=$.trim(bits[0]).split(',');
                  if(xy.length==2){
                        var x=$.trim(xy[0]);
                        var y=$.trim(xy[1]);
                        var markerPos = L.latLng([ height-y, x]);
                        var icon = zoomMapMarkerIcon(bits[2]);
                        var marker = L.marker(markerPos, icon ? {icon: icon} : {});
                        var label=bits.length>=1 && $.trim(bits[1]);
                        if(label){
                            marker.bindPopup(label);
                        }
                        marker.addTo(map);
                        if(!setInitialZoom){
                            map.setView([height-y,x], initialZoom ?? -1);
                            setInitialZoom=true;
                        }
                    }
                }
            }

            if(!setInitialZoom){
                map.setView([height/2,width/2], initialZoom ?? -2);
            }
        }
        userMapImg.src = imgUrl;
    });
    return this;
};

$(function() {
	$('.post').zoommap();
    $('.customChar').zoommap();
});
