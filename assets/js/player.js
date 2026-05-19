// ===== Persistent Music Player v4 =====
(function () {
    var player   = document.getElementById('persistent-player');
    if (!player) return;

    var btnPrev    = document.getElementById('pp-prev');
    var btnPlay    = document.getElementById('pp-play');
    var btnNext    = document.getElementById('pp-next');
    var btnShuffle = document.getElementById('pp-shuffle');
    var btnRepeat  = document.getElementById('pp-repeat');
    var btnList    = document.getElementById('pp-list');
    var btnClose   = document.getElementById('pp-close');
    var coverEl    = document.getElementById('pp-cover');
    var titleEl    = document.getElementById('pp-title');
    var singerEl   = document.getElementById('pp-singer');
    var fill       = document.getElementById('pp-progress-fill');
    var bar        = document.getElementById('pp-progress-bar');
    var curTime    = document.getElementById('pp-current');
    var durTime    = document.getElementById('pp-duration');
    var volInput   = document.getElementById('pp-volume');
    var volIcon    = document.getElementById('pp-vol-icon');
    var audio      = document.getElementById('pp-audio');
    var scIframe   = document.getElementById('pp-sc-iframe');
    var playlistEl = document.getElementById('pp-playlist');

    var scWidget  = null;
    var isSC      = false;
    var repeatMode = 'none'; // none | one | all
    var shuffleOn  = false;

    var queue    = JSON.parse(localStorage.getItem('pp_queue') || '[]');
    var queueIdx = parseInt(localStorage.getItem('pp_queue_idx') || '0');

    // ── Expose globally ──
    window.playPersistent = function (data) {
        var idx = queue.findIndex(function(s){ return s.title === data.title; });
        if (idx === -1) { queue.push(data); idx = queue.length - 1; }
        queueIdx = idx;
        saveQueue();
        doPlay(data, true);
    };

    window.setPlayerQueue = function (songs, startIdx) {
        queue    = songs;
        queueIdx = startIdx || 0;
        saveQueue();
        doPlay(queue[queueIdx], true);
    };

    function saveQueue() {
        try {
            localStorage.setItem('pp_queue', JSON.stringify(queue));
            localStorage.setItem('pp_queue_idx', String(queueIdx));
        } catch(e){}
    }

    // ── Restore on page load ──
    var saved = JSON.parse(localStorage.getItem('pp_song') || 'null');
    if (saved && (saved.mp3_url || saved.sc_url)) {
        var pos = parseFloat(localStorage.getItem('pp_pos') || '0');
        doPlay(saved, false, pos);
    }

    // ── Core play function ──
    function doPlay(data, autoplay, seekPos) {
        if (!data) return;
        seekPos = seekPos || 0;

        localStorage.setItem('pp_song', JSON.stringify(data));

        // Tăng lượt nghe khi user chủ động phát (không tăng khi restore)
        if (autoplay) {
            // Lấy song_id từ data hoặc từ URL hiện tại
            var sid = data.song_id || 0;
            if (!sid) {
                var m = window.location.href.match(/song\.php\?id=(\d+)/);
                if (m) sid = parseInt(m[1]);
            }
            console.log('[Player] view count - song_id:', sid, 'autoplay:', autoplay);
            if (sid > 0) {
                var vfd = new FormData();
                vfd.append('action', 'view');
                vfd.append('song_id', sid);
                fetch('/music_website/api.php', {method:'POST', body:vfd, credentials:'same-origin'})
                    .then(function(r){ return r.json(); })
                    .then(function(d){
                        console.log('[Player] view response:', d);
                        if (d.ok) {
                            var el = document.querySelector('.song-views-count');
                            if (el) el.textContent = d.views.toLocaleString('vi-VN');
                        }
                    }).catch(function(e){ console.error('[Player] view error:', e); });
            }
        }

        // Update UI
        titleEl.textContent  = data.title  || '';
        singerEl.textContent = data.singer || '';
        coverEl.src = data.cover || '/music_website/assets/images/default.jpg';
        coverEl.onerror = function(){ this.src='/music_website/assets/images/default.jpg'; };

        player.style.display = 'flex';
        document.body.classList.add('has-player');
        renderPlaylist();

        if (data.sc_url) {
            // ── SoundCloud ──
            isSC = true;
            audio.pause();
            audio.src = '';

            var embedSrc = 'https://w.soundcloud.com/player/?url='
                + encodeURIComponent(data.sc_url)
                + '&auto_play=' + (autoplay ? 'true' : 'false')
                + '&color=%23e94560&hide_related=true&show_comments=false'
                + '&show_user=false&show_reposts=false&visual=false';

            // Only reload iframe if different track
            if (scIframe.dataset.url !== data.sc_url) {
                scIframe.dataset.url = data.sc_url;
                scIframe.src = embedSrc;
                scWidget = null;

                scIframe.onload = function () {
                    if (typeof SC === 'undefined') return;
                    scWidget = SC.Widget(scIframe);
                    scWidget.bind(SC.Widget.Events.READY, function () {
                        if (seekPos > 0) scWidget.seekTo(seekPos * 1000);
                        scWidget.setVolume(parseInt(volInput.value));
                        if (autoplay) scWidget.play();
                    });
                    scWidget.bind(SC.Widget.Events.PLAY,  function(){ btnPlay.innerHTML='<i class="fas fa-pause"></i>'; });
                    scWidget.bind(SC.Widget.Events.PAUSE, function(){ btnPlay.innerHTML='<i class="fas fa-play"></i>'; });
                    scWidget.bind(SC.Widget.Events.FINISH, onEnded);
                    scWidget.bind(SC.Widget.Events.PLAY_PROGRESS, function(e){
                        fill.style.width = (e.relativePosition * 100) + '%';
                        curTime.textContent = fmt(e.currentPosition / 1000);
                        localStorage.setItem('pp_pos', e.currentPosition / 1000);
                        scWidget.getDuration(function(d){ durTime.textContent = fmt(d / 1000); });
                    });
                };
            } else if (autoplay && scWidget) {
                scWidget.play();
            }

        } else if (data.mp3_url) {
            // ── MP3 ──
            isSC = false;
            scIframe.src = 'about:blank';
            scIframe.dataset.url = '';
            scWidget = null;

            if (audio.dataset.src !== data.mp3_url) {
                audio.src = data.mp3_url;
                audio.dataset.src = data.mp3_url;
                audio.load();
            }

            if (seekPos > 0) {
                audio.addEventListener('canplay', function seek(){
                    audio.currentTime = seekPos;
                    audio.removeEventListener('canplay', seek);
                });
            }

            if (autoplay) {
                var p = audio.play();
                if (p && p.catch) p.catch(function(){});
            }
        }
    }

    function onEnded() {
        if (repeatMode === 'one') {
            doPlay(queue[queueIdx], true);
        } else if (queue.length > 1) {
            playNext();
        } else {
            btnPlay.innerHTML = '<i class="fas fa-play"></i>';
        }
    }

    function playNext() {
        if (!queue.length) return;
        if (shuffleOn) queueIdx = Math.floor(Math.random() * queue.length);
        else queueIdx = (queueIdx + 1) % queue.length;
        saveQueue();
        doPlay(queue[queueIdx], true);
    }

    function playPrev() {
        if (!isSC && audio.currentTime > 3) { audio.currentTime = 0; return; }
        if (!queue.length) return;
        queueIdx = (queueIdx - 1 + queue.length) % queue.length;
        saveQueue();
        doPlay(queue[queueIdx], true);
    }

    // ── Audio events ──
    audio.addEventListener('play',  function(){ btnPlay.innerHTML='<i class="fas fa-pause"></i>'; });
    audio.addEventListener('pause', function(){ btnPlay.innerHTML='<i class="fas fa-play"></i>'; });
    audio.addEventListener('ended', onEnded);
    audio.addEventListener('timeupdate', function(){
        if (!audio.duration) return;
        var pct = audio.currentTime / audio.duration * 100;
        fill.style.width = pct + '%';
        curTime.textContent = fmt(audio.currentTime);
        durTime.textContent = fmt(audio.duration);
        if (Math.floor(audio.currentTime) % 3 === 0)
            localStorage.setItem('pp_pos', audio.currentTime);
    });

    // ── Controls ──
    btnPlay.addEventListener('click', function(){
        if (isSC && scWidget) {
            scWidget.isPaused(function(p){ if(p) scWidget.play(); else scWidget.pause(); });
        } else {
            if (audio.paused) { var r = audio.play(); if(r&&r.catch) r.catch(function(){}); }
            else audio.pause();
        }
    });

    if (btnPrev) btnPrev.addEventListener('click', playPrev);
    if (btnNext) btnNext.addEventListener('click', playNext);

    if (btnShuffle) btnShuffle.addEventListener('click', function(){
        shuffleOn = !shuffleOn;
        btnShuffle.style.color = shuffleOn ? '#e94560' : '#888';
    });

    if (btnRepeat) btnRepeat.addEventListener('click', function(){
        if (repeatMode === 'none')     { repeatMode='all'; btnRepeat.style.color='#e94560'; btnRepeat.title='Lặp tất cả'; }
        else if (repeatMode === 'all') { repeatMode='one'; btnRepeat.innerHTML='<i class="fas fa-redo"></i><sup style="font-size:0.6rem;vertical-align:super;">1</sup>'; }
        else                           { repeatMode='none'; btnRepeat.style.color='#888'; btnRepeat.innerHTML='<i class="fas fa-redo"></i>'; }
    });

    if (btnList) btnList.addEventListener('click', function(){
        playlistEl.style.display = playlistEl.style.display === 'none' ? 'block' : 'none';
    });

    btnClose.addEventListener('click', function(){
        if (isSC && scWidget) scWidget.pause(); else audio.pause();
        player.style.display = 'none';
        document.body.classList.remove('has-player');
        localStorage.removeItem('pp_song');
        localStorage.removeItem('pp_pos');
        localStorage.removeItem('pp_queue');
        localStorage.removeItem('pp_queue_idx');
    });

    bar.addEventListener('click', function(e){
        var pct = e.offsetX / bar.offsetWidth;
        if (isSC && scWidget) scWidget.getDuration(function(d){ scWidget.seekTo(d * pct); });
        else if (audio.duration) audio.currentTime = audio.duration * pct;
    });

    volInput.addEventListener('input', function(){
        var v = parseInt(this.value);
        if (isSC && scWidget) scWidget.setVolume(v); else audio.volume = v / 100;
        if (volIcon) volIcon.className = v===0 ? 'fas fa-volume-mute' : v<50 ? 'fas fa-volume-down' : 'fas fa-volume-up';
    });

    if (volIcon) volIcon.addEventListener('click', function(){
        if (audio.volume > 0) { audio.volume=0; volInput.value=0; volIcon.className='fas fa-volume-mute'; }
        else { audio.volume=0.8; volInput.value=80; volIcon.className='fas fa-volume-up'; }
    });

    function renderPlaylist() {
        if (!playlistEl) return;
        playlistEl.innerHTML = '';
        queue.forEach(function(s, i){
            var li = document.createElement('div');
            li.className = 'pp-pl-item' + (i === queueIdx ? ' active' : '');
            li.innerHTML = '<img src="'+(s.cover||'/music_website/assets/images/default.jpg')+'" onerror="this.src=\'/music_website/assets/images/default.jpg\'">'
                + '<div class="pp-pl-info"><span class="pp-pl-title">'+escHtml(s.title)+'</span><span class="pp-pl-singer">'+escHtml(s.singer||'')+'</span></div>'
                + (i===queueIdx ? '<i class="fas fa-volume-up" style="color:#e94560;font-size:0.75rem;flex-shrink:0;"></i>' : '');
            li.addEventListener('click', function(){ queueIdx=i; saveQueue(); doPlay(queue[i],true); });
            playlistEl.appendChild(li);
        });
    }

    function fmt(s) {
        s = Math.floor(s||0);
        return Math.floor(s/60)+':'+(s%60<10?'0':'')+(s%60);
    }

    function escHtml(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
})();
