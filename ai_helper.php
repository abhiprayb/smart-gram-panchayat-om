<?php
if (isset($_POST['text']) && isset($_POST['inventory'])) {
    $rawText = $_POST['text'];
    $inventory = $_POST['inventory'];
    $lang = isset($_POST['lang']) ? $_POST['lang'] : 'en'; 
    
    if ($lang === 'hi') {
        $prompt = "Analyze this village complaint: '" . $rawText . "'. Available inventory tools: " . $inventory . ". Reply EXACTLY in this format in Hindi: सारांश: [5-7 words summary in Hindi] | प्राथमिकता: [उच्च, मध्यम, or निम्न] | उपकरण: [List exact tool names from the inventory in English separated by commas, or None]";
    } else {
        $prompt = "Analyze this village complaint: '" . $rawText . "'. Available inventory tools: " . $inventory . ". Reply EXACTLY in this format, nothing else: Summary: [5-7 word summary] | Priority: [High, Medium, or Low] | Tool: [List exact tool names from the inventory separated by commas, or None]";
    }
    
    $url = "https://text.pollinations.ai/prompt/" . urlencode($prompt);
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    if ($response) {
        echo $response;
    } else {
        echo $lang === 'hi' ? "सारांश: AI Error | प्राथमिकता: Unknown | उपकरण: None" : "Summary: AI Error | Priority: Unknown | Tool: None";
    }
}
?>