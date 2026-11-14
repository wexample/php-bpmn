<?php

namespace Wexample\PhpBpmn\Class\Element;

use Wexample\PhpBpmn\Enum\EventPosition;
use Wexample\PhpBpmn\Exception\BpmnModelException;

/**
 * Nodes and the flows between them: what a process holds, and a sub-process
 * too. Nodes and flows keep their order of declaration.
 */
class FlowContainer
{
    /** @var array<string, AbstractFlowNode> */
    private array $nodes = [];

    /** @var array<string, SequenceFlow> */
    private array $flows = [];

    /**
     * The flows by the node they lead to, and by the one they leave: a path
     * finder or a validator asks for both at every node, which filtered all
     * the flows each time. Built when first asked, dropped when a flow is
     * added; a flow's ends are read-only, so nothing else can make it stale.
     *
     * @var array<string, list<SequenceFlow>>|null
     */
    private ?array $incoming = null;

    /** @var array<string, list<SequenceFlow>>|null */
    private ?array $outgoing = null;

    /**
     * The events among the nodes, dropped when a node is added. What an event
     * is attached to can still change after it was added, so that is read at
     * each call, off this shorter list.
     *
     * @var list<Event>|null
     */
    private ?array $events = null;

    /**
     * @template T of AbstractFlowNode
     *
     * @param T $node
     *
     * @return T
     */
    public function addNode(AbstractFlowNode $node): AbstractFlowNode
    {
        if (isset($this->nodes[$node->getId()]) || isset($this->flows[$node->getId()])) {
            throw new BpmnModelException(sprintf('The id "%s" is used twice.', $node->getId()));
        }

        $this->nodes[$node->getId()] = $node;
        $this->events = null;

        return $node;
    }

    public function addFlow(SequenceFlow $flow): SequenceFlow
    {
        if (isset($this->nodes[$flow->getId()]) || isset($this->flows[$flow->getId()])) {
            throw new BpmnModelException(sprintf('The id "%s" is used twice.', $flow->getId()));
        }

        $this->flows[$flow->getId()] = $flow;
        $this->incoming = null;
        $this->outgoing = null;

        return $flow;
    }

    /**
     * @return array<string, AbstractFlowNode>
     */
    public function getNodes(): array
    {
        return $this->nodes;
    }

    public function getNode(string $id): ?AbstractFlowNode
    {
        return $this->nodes[$id] ?? null;
    }

    public function hasNode(string $id): bool
    {
        return isset($this->nodes[$id]);
    }

    /**
     * @template T of AbstractFlowNode
     *
     * @param class-string<T> $class
     *
     * @return array<string, T>
     */
    public function getNodesOf(string $class): array
    {
        return array_filter($this->nodes, static fn (AbstractFlowNode $node) => $node instanceof $class);
    }

    /**
     * @return array<string, SequenceFlow>
     */
    public function getFlows(): array
    {
        return $this->flows;
    }

    public function getFlow(string $id): ?SequenceFlow
    {
        return $this->flows[$id] ?? null;
    }

    /**
     * @return list<SequenceFlow>
     */
    public function getIncoming(string $nodeId): array
    {
        if (null === $this->incoming) {
            $this->indexFlows();
        }

        return $this->incoming[$nodeId] ?? [];
    }

    /**
     * @return list<SequenceFlow>
     */
    public function getOutgoing(string $nodeId): array
    {
        if (null === $this->outgoing) {
            $this->indexFlows();
        }

        return $this->outgoing[$nodeId] ?? [];
    }

    // In the order of declaration, as filtering the flows gave them.
    private function indexFlows(): void
    {
        $this->incoming = [];
        $this->outgoing = [];

        foreach ($this->flows as $flow) {
            $this->incoming[$flow->getTarget()][] = $flow;
            $this->outgoing[$flow->getSource()][] = $flow;
        }
    }

    /**
     * @return list<Event>
     */
    private function getEvents(): array
    {
        return $this->events ??= array_values($this->getNodesOf(Event::class));
    }

    /**
     * The boundary events attached to an activity.
     *
     * @return list<Event>
     */
    public function getBoundaryEvents(string $activityId): array
    {
        return array_values(array_filter(
            $this->getEvents(),
            static fn (Event $event) => $event->getAttachedTo() === $activityId
        ));
    }

    /**
     * @return list<Event>
     */
    public function getStartEvents(): array
    {
        return array_values(array_filter(
            $this->getEvents(),
            static fn (Event $event) => $event->getPosition() === EventPosition::START
        ));
    }
}
