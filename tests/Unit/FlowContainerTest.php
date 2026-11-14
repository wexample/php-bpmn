<?php

declare(strict_types=1);

namespace Wexample\PhpBpmn\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Wexample\PhpBpmn\Class\Element\Event;
use Wexample\PhpBpmn\Class\Element\FlowContainer;
use Wexample\PhpBpmn\Class\Element\SequenceFlow;
use Wexample\PhpBpmn\Class\Element\Task;
use Wexample\PhpBpmn\Enum\EventPosition;

/**
 * The flows around a node and the events on an activity, as declared, and
 * still right after the container has been asked once and then added to.
 */
class FlowContainerTest extends TestCase
{
    public function testFlowsAroundANodeComeInTheirOrderOfDeclaration(): void
    {
        $container = $this->container();

        $this->assertSame(['a_b', 'a_c'], $this->ids($container->getOutgoing('a')));
        $this->assertSame(['a_c', 'b_c'], $this->ids($container->getIncoming('c')));
        $this->assertSame([], $container->getIncoming('a'));
        $this->assertSame([], $container->getOutgoing('nowhere'));
    }

    public function testAFlowAddedAfterAQuestionIsSeen(): void
    {
        $container = $this->container();
        $this->assertSame(['a_b', 'a_c'], $this->ids($container->getOutgoing('a')));

        $container->addFlow(new SequenceFlow('a_d', 'a', 'd'));
        $container->addFlow(new SequenceFlow('d_c', 'd', 'c'));

        $this->assertSame(['a_b', 'a_c', 'a_d'], $this->ids($container->getOutgoing('a')));
        $this->assertSame(['a_c', 'b_c', 'd_c'], $this->ids($container->getIncoming('c')));
    }

    public function testAnEventAttachedOrAddedAfterAQuestionIsSeen(): void
    {
        $container = $this->container();
        $timer = $container->addNode(new Event('timer', position: EventPosition::BOUNDARY));
        $this->assertSame([], $container->getBoundaryEvents('b'));
        $this->assertSame(['start'], $this->ids($container->getStartEvents()));

        $timer->setAttachedTo('b');
        $container->addNode((new Event('error', position: EventPosition::BOUNDARY))->setAttachedTo('b'));
        $container->addNode(new Event('other_start'));

        $this->assertSame(['timer', 'error'], $this->ids($container->getBoundaryEvents('b')));
        $this->assertSame(['start', 'other_start'], $this->ids($container->getStartEvents()));
    }

    private function container(): FlowContainer
    {
        $container = new FlowContainer();
        $container->addNode(new Event('start'));

        foreach (['a', 'b', 'c', 'd'] as $id) {
            $container->addNode(new Task($id));
        }

        $container->addFlow(new SequenceFlow('a_b', 'a', 'b'));
        $container->addFlow(new SequenceFlow('a_c', 'a', 'c'));
        $container->addFlow(new SequenceFlow('b_c', 'b', 'c'));

        return $container;
    }

    /** @param list<object> $elements */
    private function ids(array $elements): array
    {
        return array_map(static fn (object $element) => $element->getId(), $elements);
    }
}
