<?php
// Setup → Topics: how to add learning outcomes to a list. Open by itself while the list has none.
// Needs $form (with 'outcomes', the text in the Learning outcomes box).
$open = trim($form['outcomes']) === '';
?>
<details class="callout" id="outcomes-help"<?= $open ? ' open' : '' ?>>
    <summary>How to add learning outcomes</summary>
    <ol>
        <li>
            <strong>Paste the outcomes</strong> into the <em>Learning outcomes</em> box below, one per line, each starting
            with its code. Copying them from the specification (curriculumonline.ie) is fine; "Strand 1" heading lines can stay in.
            <pre class="callout-example">1.1 Understand the concepts and approaches required when solving an engineering problem
1.2 Demonstrate a range of manufacturing processes
2.1 Understand the key stages of the engineering design process</pre>
        </li>
        <li>
            <strong>Link each topic to its outcomes:</strong> in the <em>Topics and sub-topics</em> box, add the codes it
            covers in square brackets at the end of its line. A sub-topic can have its own.
            <pre class="callout-example">Materials [1.4, 2.3]
  - Woods [2.7]
  - Metals
Mechanisms [1.1, 3.3]</pre>
        </li>
        <li><strong>Save the list.</strong> The two boxes can be filled in either order: codes are kept on the topics even before their outcomes are added. Any code that isn't in the Learning outcomes box is listed after saving, so a typo is easy to spot.</li>
        <li>
            <strong>See the coverage</strong> on each class's Topics tab: how many outcomes are covered, which topics cover each one,
            and any outcome no topic covers yet.
        </li>
    </ol>
    <p class="muted small">
        An outcome counts as covered once the class has done any topic linked to it: a sub-topic when it's ticked, and a topic
        with sub-topics when all of them are ticked. Changing only the codes in [ ] keeps a class's ticks, and rewording an
        outcome keeps its links. Strands come from the first number of the code (1.x is Strand 1).
    </p>
</details>
