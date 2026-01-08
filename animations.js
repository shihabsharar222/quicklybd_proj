document.addEventListener("DOMContentLoaded", function() {
    
    // initialize all express animations
    const expressStages = document.querySelectorAll('.express-stage');
    
    expressStages.forEach(stage => {
        const pikachuHTML = `
            <div class="pikachu-container">
                <div class="pk-speed-layer">
                    <div class="pk-line"></div>
                    <div class="pk-line"></div>
                    <div class="pk-line"></div>
                    <div class="pk-spark"></div>
                    <div class="pk-spark"></div>
                    <div class="pk-dust"></div>
                </div>

                <div class="pk-exclamation">!</div>
                <div class="pk-box"></div>
                
                <div class="pk-tail">
                    <div class="pk-tail-seg ts1"></div>
                    <div class="pk-tail-seg ts2"></div>
                    <div class="pk-tail-seg ts3"></div>
                </div>
                
                <div class="pk-leg left"></div>
                <div class="pk-leg right"></div>
                
                <div class="pk-body"></div>
                
                <div class="pk-arm left"></div>
                <div class="pk-arm right"></div>
                
                <div class="pk-head">
                    <div class="pk-ear left"></div>
                    <div class="pk-ear right"></div>
                    <div class="pk-eye left"></div>
                    <div class="pk-eye right"></div>
                    <div class="pk-cheek left"></div>
                    <div class="pk-cheek right"></div>
                    <div class="pk-nose"></div>
                    <div class="pk-mouth"></div>
                </div>
            </div>
            <div class="scene-door"><i class="fa-solid fa-door-closed"></i></div>
        `;
        stage.innerHTML = pikachuHTML;
    });

    // initialize all regular animations
    const turtleStages = document.querySelectorAll('.turtle-stage');
    
    turtleStages.forEach(stage => {
        const turtleHTML = `
            <div class="turtle-container">
                <div class="tl-exclamation">!</div>
                <div class="tl-box"></div>
                <div class="tl-shell"></div>
                <div class="tl-head">
                    <div class="tl-eye"></div>
                </div>
                <div class="tl-leg f"></div>
                <div class="tl-leg b"></div>
            </div>
            <div class="scene-door"><i class="fa-solid fa-door-closed"></i></div>
        `;
        stage.innerHTML = turtleHTML;
    });
});