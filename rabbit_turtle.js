document.addEventListener("DOMContentLoaded", function() {
    
    // initialize all express char
    const expressStages = document.querySelectorAll('.express-stage');
    
    expressStages.forEach(stage => {
        // build the html for the rabbit
        const rabbitHTML = `
            <div class="rabbit-container">
                <!-- SPEED LAYER -->
                <div class="rb-speed-layer">
                    <div class="rb-line"></div>
                    <div class="rb-line"></div>
                    <div class="rb-dust"></div>
                </div>

                <div class="rb-exclamation">!</div>
                <div class="rb-box"></div>
                
                <div class="rb-tail"></div>
                
                <div class="rb-leg left"></div>
                <div class="rb-leg right"></div>
                
                <div class="rb-body"></div>
                <div class="rb-belly"></div>
                
                <div class="rb-arm left"></div>
                <div class="rb-arm right"></div>
                
                <div class="rb-head">
                    <div class="rb-ear left"></div>
                    <div class="rb-ear right"></div>
                    <div class="rb-eye left"></div>
                    <div class="rb-eye right"></div>
                    <div class="rb-nose"></div>
                    <div class="rb-mouth"></div>
                </div>
            </div>
            <div class="scene-door"><i class="fa-solid fa-door-closed"></i></div>
        `;
        
        stage.innerHTML = rabbitHTML;
    });

    // initialize all regular char
    const turtleTracks = document.querySelectorAll('.turtle-track');
    
    turtleTracks.forEach(track => {
        // build the html for turtle
        const turtleHTML = `
            <div class="turtle-container">
                <div class="tl-box"></div>
                <div class="tl-shell"></div>
                <div class="tl-head">
                    <div class="tl-eye"></div>
                </div>
                <div class="tl-leg f"></div>
                <div class="tl-leg b"></div>
            </div>
        `;
        
        track.innerHTML = turtleHTML;
    });
});